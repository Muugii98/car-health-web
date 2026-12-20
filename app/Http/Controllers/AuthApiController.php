<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use App\Support\SmsService;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

/// Мобайл аппын бүртгэл / нэвтрэлт (fat-admin-ийн CustomerController-тэй ижил хариуны бүтэц:
/// {status, msg, data, token}). Утас + нууц үгээр. «Бүртгүүлэх» дармагц хэрэглэгч
/// `status = 0`-той, 6 оронтой баталгаажуулах кодтой нь `users`-д үүснэ. Утас
/// баталгаажмагц `status` нь 1 болж, код арилна.
/// role: 2 = хэрэглэгч, 3 = дэлгүүр (Flutter: role 0/1 → энд 2/3 болгон хөрвүүлнэ).
class AuthApiController extends Controller
{
    const ROLE_USER = 2;
    const ROLE_SHOP = 3;
    const ROLE_REPAIR = 5; // Засварын газар
    const ROLE_TESTER = 6; // App Store / Google Play шалгагчийн туршилтын данс (хэрэглэгчийн тал)
    const ROLE_SHOP_TESTER = 7; // Дэлгүүрийн шалгагчийн данс: дэлгүүр шиг, төлбөр нууна

    /// Апп-аар өөрөө бүртгүүлж, нэвтэрч болох эрхүүд (admin нь зөвхөн веб).
    const APP_ROLES = [self::ROLE_USER, self::ROLE_SHOP, self::ROLE_REPAIR, self::ROLE_TESTER, self::ROLE_SHOP_TESTER];

    /// Апп-аар өөрөө бүртгүүлж болох эрхүүд. Дэлгүүр, засварын газрыг одоогоор зөвхөн
    /// админ панелаас бүртгэнэ (банкны данс аюулгүй байдлын улмаас). Нэвтрэх нь APP_ROLES хэвээр.
    const SIGNUP_ROLES = [self::ROLE_USER];

    /// Дэлгүүр, засварын газар — `shops` хүснэгтэд бүртгэлтэй бизнесийн эрхүүд.
    /// Дэлгүүрийн шалгагч (role 7) ч дэлгүүр шиг ажиллана.
    const BUSINESS_ROLES = [self::ROLE_SHOP, self::ROLE_REPAIR, self::ROLE_SHOP_TESTER];


    /// GET /api/auth/role   бүртгүүлэхэд сонгох эрхүүд (roles хүснэгтээс). fat-ийн /api/auth/role-тэй адил.
    function roles()
    {
        $roles = DB::table('roles')->whereIn('id', self::SIGNUP_ROLES)->whereNull('deleted_at')
            ->orderBy('id')->select('id', 'name', 'display_name', 'description')->get();
        return response()->json(['status' => true, 'data' => $roles]);
    }

    /// POST /api/auth/send-code   phone
    /// Баталгаажуулалтын шинэ 6 оронтой код үүсгэж `users.verified_code`-д хадгалан,
    /// SMS-ээр илгээнэ (одоогоор туршилтын горим: код зөвхөн лог руу бичигдэнэ —
    /// App\\Support\\SmsService-ийг үз). Зөвхөн баталгаажаагүй (`status = 0`) бүртгэлд
    /// код илгээнэ; идэвхтэй хэрэглэгчид илгээхгүй.
    function sendCode()
    {
        $validator = Validator::make(request()->only('phone'), [
            'phone' => ['required', 'regex:/^\\d{8}$/'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'msg' => 'Утасны дугаар 8 оронтой байх ёстой']);
        }
        $phone = trim((string) request('phone'));
        if (!Schema::hasColumn('users', 'verified_code')) {
            return response()->json(['status' => false, 'msg' => 'Баталгаажуулалтын систем бэлэн биш байна. Түр хүлээнэ үү']);
        }
        $user = DB::table('users')->where('phone', $phone)->whereNull('deleted_at')->first();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Эхлээд бүртгүүлнэ үү']);
        }
        if ((int) $user->status !== 0) {
            return response()->json(['status' => true, 'msg' => 'Утасны дугаар аль хэдийн баталгаажсан байна']);
        }
        if (cache("phone_verify_sent:{$phone}")) {
            return response()->json(['status' => false, 'msg' => 'Код сая илгээгдсэн байна. Түр хүлээгээд дахин оролдоно уу']);
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('users')->where('id', $user->id)->update([
            'verified_code' => $code,
            'updated_at' => now(),
        ]);
        $sent = SmsService::sendVerificationCode($phone, $code);
        if (!$sent) {
            return response()->json(['status' => false, 'msg' => 'Код илгээж чадсангүй. Дахин оролдоно уу']);
        }
        cache(["phone_verify_sent:{$phone}" => now()->timestamp], now()->addSeconds(60));
        return response()->json(['status' => true, 'msg' => 'Баталгаажуулах код илгээгдлээ']);
    }

    /// POST /api/auth/verify-phone   phone, code, [password]
    /// `users.verified_code`-д хадгалагдсан кодтой таарвал хэрэглэгчийг идэвхжүүлнэ:
    /// `status` нь 1 болж, код арилна. `password` дамжуулсан бол token буцаана.
    function verifyPhone()
    {
        $validator = Validator::make(request()->only('phone', 'code'), [
            'phone' => ['required', 'regex:/^\\d{8}$/'],
            'code' => ['required', 'regex:/^\\d{6}$/'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'msg' => 'Код буруу байна']);
        }
        $phone = trim((string) request('phone'));
        $code = trim((string) request('code'));
        $user = DB::table('users')->where('phone', $phone)->whereNull('deleted_at')->first();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Эхлээд бүртгүүлнэ үү']);
        }
        if ((int) $user->status !== 0) {
            return response()->json(['status' => true, 'msg' => 'Утасны дугаар аль хэдийн баталгаажсан байна']);
        }
        $stored = Schema::hasColumn('users', 'verified_code') ? (string) ($user->verified_code ?? '') : '';
        if ($stored === '') {
            return response()->json(['status' => false, 'msg' => 'Код хүчингүй байна. Кодыг дахин илгээнэ үү']);
        }
        if (!hash_equals($stored, $code)) {
            return response()->json(['status' => false, 'msg' => 'Код буруу байна']);
        }
        DB::table('users')->where('id', $user->id)->update([
            'status' => 1,
            'verified_code' => null,
            'updated_at' => now(),
        ]);
        cache()->forget("phone_verify_sent:{$phone}");
        $password = request('password');
        if ($password !== null && $password !== '') {
            return $this->respondWithToken($phone, $password, 'Утасны дугаар баталгаажууллаа', (int) $user->id);
        }
        return response()->json([
            'status' => true,
            'msg' => 'Утасны дугаар баталгаажууллаа',
            'data' => ['id' => (int) $user->id, 'phone' => $phone, 'status' => 1],
            'token' => null,
        ]);
    }

    /// POST /api/auth/forgot-password   phone
    /// Нууц үг сэргээх 6 оронтой код үүсгэж SMS-ээр илгээнэ. Кодыг DB-д биш cache-д
    /// 10 минут хадгална (`verified_code` нь бүртгэлийн баталгаажуулалтад зориулагдсан).
    /// Зөвхөн идэвхтэй (`status = 1`), апп-д нэвтэрдэг эрхтэй хэрэглэгчид илгээнэ.
    function forgotPassword()
    {
        $validator = Validator::make(request()->only('phone'), [
            'phone' => ['required', 'regex:/^\\d{8}$/'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'msg' => 'Утасны дугаар 8 оронтой байх ёстой']);
        }
        $phone = trim((string) request('phone'));
        $user = DB::table('users')->where('phone', $phone)->whereNull('deleted_at')->first();
        if (!$user || !in_array((int) $user->role, self::APP_ROLES, true)) {
            return response()->json(['status' => false, 'msg' => 'Энэ дугаараар бүртгэл олдсонгүй']);
        }
        if ((string) $user->status === '0') {
            // Баталгаажаагүй бүртгэл: эхлээд утсаа баталгаажуулна.
            return response()->json(['status' => false, 'msg' => 'Таны бүртгэл баталгаажаагүй байна. Дахин бүртгүүлнэ үү']);
        }
        if (cache("pw_reset_sent:{$phone}")) {
            return response()->json(['status' => false, 'msg' => 'Код сая илгээгдсэн байна. Түр хүлээгээд дахин оролдоно уу']);
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        if (!SmsService::sendVerificationCode($phone, $code)) {
            return response()->json(['status' => false, 'msg' => 'Код илгээж чадсангүй. Дахин оролдоно уу']);
        }
        cache(["pw_reset:{$phone}" => ['code' => $code, 'tries' => 0]], now()->addMinutes(10));
        cache(["pw_reset_sent:{$phone}" => now()->timestamp], now()->addSeconds(60));
        return response()->json(['status' => true, 'msg' => 'Сэргээх код илгээгдлээ']);
    }

    /// POST /api/auth/reset-password   phone, code, password
    /// Код таарвал шинэ нууц үгийг хадгалж, шууд нэвтрүүлнэ (login-тэй ижил хариу).
    /// Буруу кодыг 5 удаа оруулбал код хүчингүй болно.
    function resetPassword()
    {
        $validator = Validator::make(request()->only('phone', 'code', 'password'), [
            'phone' => ['required', 'regex:/^\\d{8}$/'],
            'code' => ['required', 'regex:/^\\d{6}$/'],
            'password' => 'required|min:4',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Талбарыг зөв бөглөнө үү! (Нууц үг дор хаяж 4 тэмдэгт)',
            ]);
        }
        $phone = trim((string) request('phone'));
        $key = "pw_reset:{$phone}";
        $entry = cache($key);
        if (!is_array($entry) || empty($entry['code'])) {
            return response()->json(['status' => false, 'msg' => 'Код хүчингүй байна. Кодыг дахин илгээнэ үү']);
        }
        if (!hash_equals((string) $entry['code'], trim((string) request('code')))) {
            $entry['tries'] = (int) ($entry['tries'] ?? 0) + 1;
            if ($entry['tries'] >= 5) {
                cache()->forget($key);
                return response()->json(['status' => false, 'msg' => 'Олон удаа буруу оруулсан. Кодыг дахин илгээнэ үү']);
            }
            cache([$key => $entry], now()->addMinutes(10));
            return response()->json(['status' => false, 'msg' => 'Код буруу байна']);
        }
        $user = DB::table('users')->where('phone', $phone)->whereNull('deleted_at')->first();
        if (!$user || (string) $user->status === '0') {
            cache()->forget($key);
            return response()->json(['status' => false, 'msg' => 'Энэ дугаараар бүртгэл олдсонгүй']);
        }
        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make(request('password')),
            'updated_at' => now(),
        ]);
        cache()->forget($key);
        cache()->forget("pw_reset_sent:{$phone}");
        return $this->respondWithToken($phone, request('password'), 'Нууц үг шинэчлэгдлээ', (int) $user->id);
    }

    /// POST /api/auth/register
    /// phone, password, name, role(одоогоор зөвхөн 2; 3|5 → "админ бүртгэнэ"), [shop_name — бизнесийн нэр]
    /// (хуучин апп: role 0 → 2, role 1 → 3). Хаягийг профайл дотор (/api/profile/update) оруулна.
    ///
    /// Хэрэглэгч `status = 0`-той, 6 оронтой баталгаажуулах кодтой үүснэ.
    /// Апп дараа нь баталгаажуулах хуудас нээж, `/api/auth/verify-phone`-аар шалгана.
    /// `status = 0` хэрэглэгч нэвтрэх боломжгүй.
    function register()
    {
        $role = (int) request('role');
        if ($role === 0) $role = self::ROLE_USER;       // хуучин апп
        elseif ($role === 1) $role = self::ROLE_SHOP;   // хуучин апп
        if (in_array($role, self::BUSINESS_ROLES, true) && !in_array($role, self::SIGNUP_ROLES, true)) {
            return response()->json([
                'status' => false,
                'msg' => 'Дэлгүүр, засварын газрыг админ бүртгэнэ. Бидэнтэй холбогдоно уу.',
            ]);
        }
        if (!in_array($role, self::SIGNUP_ROLES, true)) {
            return response()->json(['status' => false, 'msg' => 'Бүртгүүлэх эрхээ сонгоно уу']);
        }
        $isBusiness = in_array($role, self::BUSINESS_ROLES, true);

        $rules = [
            'phone' => ['required', 'regex:/^\d{8}$/'],
            'password' => 'required|min:4',
            'name' => 'required',
        ];
        if ($isBusiness) {
            $rules['shop_name'] = 'required';
        }
        $validator = Validator::make(request()->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Талбарыг зөв бөглөнө үү!',
            ]);
        }

        $phone = trim(request('phone'));
        $existing = DB::table('users')->where('phone', $phone)->whereNull('deleted_at')->first();
        if ($existing && (int) $existing->status !== 0) {
            return response()->json(['status' => false, 'msg' => 'Энэ дугаар бүртгэлтэй байна!']);
        }
        if (!Schema::hasColumn('users', 'verified_code')) {
            return response()->json(['status' => false, 'msg' => 'Баталгаажуулалтын систем бэлэн биш байна. Түр хүлээнэ үү']);
        }
        // Шинэ код: 6 оронтой, эхний орон 0 байж болно.
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $userId = DB::transaction(function () use ($phone, $role, $isBusiness, $code, $existing) {
            $data = [
                'login' => $phone,
                'phone' => $phone,
                'password' => Hash::make(request('password')),
                'role' => $role,
                'first_name' => trim(request('name')),
                'email' => $phone . '@car-health.mn',
                'register_number' => 'ch' . $phone,
                // Баталгаажуулаагүй хэрэглэгч: status = 0, код `verified_code`-д хадгалагдана.
                'status' => 0,
                'verified_code' => $code,
            ];
            if ($existing) {
                // Ижил утастай баталгаажаагүй бүртгэл дахин оролдвол мэдээллийг шинэчилж, шинэ код өгнө.
                DB::table('users')->where('id', $existing->id)->update($data);
                $id = (int) $existing->id;
            } else {
                $id = DB::table('users')->insertGetId($data);
            }
            if ($isBusiness) {
                DB::table('shops')->where('user_id', $id)->whereNull('deleted_at')->delete();
                DB::table('shops')->insert([
                    'user_id' => $id,
                    'name' => trim(request('shop_name')),
                    'address' => trim((string) request('shop_address')) ?: null,
                    'contact_name' => trim(request('name')),
                    'status' => 'pending',
                ]);
            }
            return $id;
        });

        $sent = SmsService::sendVerificationCode($phone, $code);
        if (!$sent) {
            return response()->json(['status' => false, 'msg' => 'Код илгээж чадсангүй. Дахин оролдоно уу']);
        }
        cache(["phone_verify_sent:{$phone}" => now()->timestamp], now()->addSeconds(60));
        return response()->json([
            'status' => true,
            'msg' => 'Баталгаажуулах код илгээгдлээ',
            'data' => ['id' => $userId, 'phone' => $phone, 'status' => 0],
            'token' => null,
        ]);
    }

    /// POST /api/auth/login   phone, password   (эрхийг серверээс хариуны `data.role`-д буцаана; апп түүгээр дэлгэц сонгоно)
    function login()
    {
        $validator = Validator::make(request()->only('phone', 'password'), [
            'phone' => 'required',
            'password' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'error' => $validator->errors(), 'msg' => 'Талбарыг гүйцэд бөглөнө үү!']);
        }
        return $this->respondWithToken(trim(request('phone')), request('password'), 'Амжилттай нэвтэрлээ');
    }

    /// GET /api/auth/me  (Authorization: Bearer <token>)
    function me()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
        }
        return response()->json(['status' => true, 'data' => self::payload($user->id)]);
    }

    /// POST /api/auth/delete  (Authorization: Bearer <token>)
    /// Бүртгэлийг бодитоор устгахгүй: `users.deleted_at`-ыг бөглөнө. Устсан
    /// хэрэглэгч дахин нэвтэрч чадахгүй (login `deleted_at`-тай мөрийг олдоггүй).
    /// Мөн push токенуудыг хааж, одоогийн token-ыг унтраана.
    function delete()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
        }

        $id = (int) $user->id;
        $now = now();

        DB::table('users')->where('id', $id)->whereNull('deleted_at')->update([
            'deleted_at' => $now,
            'status' => 0,
        ]);

        // Энэ хэрэглэгчийн утас руу цаашид мэдэгдэл явахгүй.
        DB::table('device_tokens')->where('user_id', $id)->whereNull('deleted_at')
            ->update(['deleted_at' => $now, 'updated_at' => $now]);

        // 30 хоногийн token-ыг хүчингүй болгоно.
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (\Throwable $e) {
            // Token унтраах боломжгүй ч бүртгэл устсан хэвээр.
        }

        return response()->json(['status' => true, 'msg' => 'Бүртгэл устсан']);
    }

    private function respondWithToken($phone, $password, $msg, $userId = null)
    {
        $user = DB::table('users')->where('phone', $phone)->whereNull('deleted_at')->first();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Та бүртгэлгүй байна', 'error' => 'Unauthorized']);
        }
        if ((string) $user->status === '0') {
            return response()->json(['status' => false, 'msg' => 'Таны бүртгэл идэвхгүй байна', 'error' => 'Inactive']);
        }
        // Апп-аар зөвхөн хэрэглэгч, дэлгүүр, засварын газар нэвтэрнэ (admin нь веб).
        if (!in_array((int) $user->role, self::APP_ROLES, true)) {
            return response()->json(['status' => false, 'msg' => 'Энэ эрхээр апп-д нэвтрэх боломжгүй']);
        }
        try {
            // .env-ийн JWT_TTL (30 мин) богино тул апп-ын token-ийг 30 хоног хүчинтэй болгоно.
            $token = JWTAuth::claims(['exp' => Carbon::now()->addDays(30)->timestamp])
                ->attempt(['phone' => $phone, 'password' => $password]);
        } catch (JWTException $e) {
            return response()->json(['status' => false, 'msg' => 'Алдаа гарлаа!', 'exception' => $e->getMessage()], 500);
        }
        if (!$token) {
            return response()->json(['status' => false, 'msg' => 'Нэвтрэх нэр эсвэл нууц үг буруу байна', 'error' => 'Unauthorized'], 401);
        }
        return response()->json([
            'status' => true,
            'msg' => $msg,
            'data' => self::payload($user->id),
            'token' => $token,
        ]);
    }

    /// Апп-д хэрэгтэй талбарууд (нууц үг, дотоод талбаргүй).
    public static function payload($userId)
    {
        $u = DB::table('users')->where('id', $userId)
            ->select('id', 'phone', 'role', 'first_name as name', 'avatar')->first();
        $u->role = (int) $u->role;
        $u->is_shop = in_array($u->role, self::BUSINESS_ROLES, true);
        // Дэлгүүрийн шалгагчийн данс (role 7): апп төлбөрийн хэсгийг нууна.
        $u->shop_tester = ($u->role === self::ROLE_SHOP_TESTER);
        $u->shop = $u->is_shop
            ? DB::table('shops')->where('user_id', $userId)->whereNull('deleted_at')
                ->select(array_merge(
                    ['id', 'name', 'address', 'logo', 'description', 'status'],
                    // `lat`, `lng` багана migration ажиллахаас өмнө байхгүй байж болно
                    Schema::hasColumn('shops', 'lat') ? ['lat', 'lng'] : [],
                    Schema::hasColumn('shops', 'contact_phone') ? ['contact_phone'] : [],
                    // Хэрэглэгч төлбөр шилжүүлэх данс (зөвхөн админ засна / дансны хүсэлтийг батална)
                    Schema::hasColumn('shops', 'bank_account') ? ['bank_name', 'bank_account', 'bank_account_name'] : []
                ))->first()
            : null;
        if ($u->shop && property_exists($u->shop, 'lat')) {
            $u->shop->lat = $u->shop->lat === null ? null : (float) $u->shop->lat;
            $u->shop->lng = $u->shop->lng === null ? null : (float) $u->shop->lng;
        }
        return $u;
    }
}
