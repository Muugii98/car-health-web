<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/// Админ: дэлгүүр / засварын газар бүртгэх, засах, дансны солих хүсэлт батлах: /admin/api/*
/// (jwt + admin middleware — зөвхөн role 4)
/// Дэлгүүр апп-аар өөрөө бүртгүүлж, дансаа засаж чадахгүй (аюулгүй байдал):
/// данс солих бол `shop_bank_requests`-д хүсэлт үүсгэж, энд админ батална.
class AdminShopController extends Controller
{
    const BANK_FIELDS = ['bank_name', 'bank_account', 'bank_account_name'];
    const SHOP_STATUSES = ['pending', 'active', 'blocked'];

    /// Дансны талбаруудын дүрэм — апп-ын /api/shop/bank-request-тэй ижил.
    static function bankRules(): array
    {
        return [
            'bank_name' => 'required|max:60',
            'bank_account' => ['required', 'regex:/^[A-Za-z0-9 ]{4,40}$/'],
            'bank_account_name' => 'required|max:100',
        ];
    }

    /// POST /admin/api/shops   шинэ дэлгүүр / засварын газар бүртгэх
    /// phone (нэвтрэх, 8 оронтой), password, name (холбоо барих хүн), role (3 дэлгүүр | 5 засвар, default 3),
    /// shop_name, shop_address, [shop_phone], [district], [description], bank_name, bank_account, bank_account_name
    function create()
    {
        $rules = array_merge([
            'phone' => ['required', 'regex:/^\d{8}$/'],
            'password' => 'required|min:6',
            'name' => 'required|max:100',
            'role' => 'nullable|in:' . implode(',', AuthApiController::BUSINESS_ROLES),
            'shop_name' => 'required|max:150',
            'shop_address' => 'required|max:255',
            'shop_phone' => ['nullable', 'regex:/^\d{8}$/'],
            'district' => 'nullable|max:100',
            'description' => 'nullable|max:1000',
        ], self::bankRules());
        if ($error = $this->validate_($rules)) return $error;

        $phone = trim(request('phone'));
        if (DB::table('users')->where('phone', $phone)->whereNull('deleted_at')->exists()) {
            return response()->json(['status' => false, 'msg' => 'Энэ дугаар бүртгэлтэй байна!']);
        }

        $shopId = DB::transaction(function () use ($phone) {
            $userId = DB::table('users')->insertGetId([
                'login' => $phone,
                'phone' => $phone,
                'password' => Hash::make(request('password')),
                'role' => (int) (request('role') ?: AuthApiController::ROLE_SHOP),
                'first_name' => trim(request('name')),
                'email' => $phone . '@car-health.mn',
                'register_number' => 'ch' . $phone,
                'status' => 1,
            ]);
            return DB::table('shops')->insertGetId(array_merge([
                'user_id' => $userId,
                'name' => trim(request('shop_name')),
                'address' => trim(request('shop_address')),
                'contact_name' => trim(request('name')),
                'contact_phone' => trim((string) request('shop_phone')) ?: $phone,
                'district' => trim((string) request('district')) ?: null,
                'description' => trim((string) request('description')) ?: null,
                'status' => 'active',
            ], $this->bankInput()));
        });

        return response()->json(['status' => true, 'msg' => 'Дэлгүүр бүртгэгдлээ', 'data' => $this->shopRow($shopId)]);
    }

    /// GET /admin/api/shops/{id}   дэлгүүрийн бүтэн мэдээлэл (данс, эзэмшигч, хүлээгдэж буй дансны хүсэлт)
    function detail($id)
    {
        $shop = $this->shopRow($id);
        if (!$shop) {
            return response()->json(['status' => false, 'msg' => 'Дэлгүүр олдсонгүй']);
        }
        return response()->json(['status' => true, 'data' => $shop]);
    }

    /// POST /admin/api/shops/{id}   дэлгүүр засах
    /// name, shop_name, shop_address, [shop_phone], [district], [description], status (pending|active|blocked),
    /// bank_name, bank_account, bank_account_name, [password — хоосон бол өөрчлөхгүй]
    /// Админ дансыг шууд солибол хүлээгдэж буй дансны хүсэлтүүд цуцлагдана.
    function update($id)
    {
        $shop = DB::table('shops')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$shop) {
            return response()->json(['status' => false, 'msg' => 'Дэлгүүр олдсонгүй']);
        }
        $rules = array_merge([
            'name' => 'required|max:100',
            'shop_name' => 'required|max:150',
            'shop_address' => 'required|max:255',
            'shop_phone' => ['nullable', 'regex:/^\d{8}$/'],
            'district' => 'nullable|max:100',
            'description' => 'nullable|max:1000',
            'status' => 'required|in:' . implode(',', self::SHOP_STATUSES),
            'password' => 'nullable|min:6',
        ], self::bankRules());
        if ($error = $this->validate_($rules)) return $error;

        DB::transaction(function () use ($shop) {
            $userData = ['first_name' => trim(request('name'))];
            if (request()->filled('password')) {
                $userData['password'] = Hash::make(request('password'));
            }
            DB::table('users')->where('id', $shop->user_id)->update($userData);

            $bank = $this->bankInput();
            DB::table('shops')->where('id', $shop->id)->update(array_merge([
                'name' => trim(request('shop_name')),
                'address' => trim(request('shop_address')),
                'contact_name' => trim(request('name')),
                'contact_phone' => trim((string) request('shop_phone')) ?: null,
                'district' => trim((string) request('district')) ?: null,
                'description' => trim((string) request('description')) ?: null,
                'status' => request('status'),
            ], $bank));

            if ($this->bankChanged($shop, $bank)) {
                DB::table('shop_bank_requests')->where('shop_id', $shop->id)->where('status', 'pending')
                    ->update([
                        'status' => 'cancelled',
                        'admin_note' => 'Админ дансыг шууд зассан',
                        'reviewed_by' => auth()->id(),
                        'reviewed_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        });

        return response()->json(['status' => true, 'msg' => 'Хадгаллаа', 'data' => $this->shopRow($shop->id)]);
    }

    /// GET /admin/api/bank-requests?status=pending|approved|rejected|cancelled   (default pending, шинэ нь эхэндээ)
    /// old_* = хүсэлт үүсэх үеийн данс, current_* = одоогийн данс (харьцуулахад)
    function bankRequests()
    {
        $rows = DB::table('shop_bank_requests as b')
            ->join('shops as s', 's.id', '=', 'b.shop_id')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->leftJoin('users as a', 'a.id', '=', 'b.reviewed_by')
            ->where('b.status', request('status', 'pending'))
            ->select('b.id', 'b.shop_id', 'b.bank_name', 'b.bank_account', 'b.bank_account_name',
                'b.old_bank_name', 'b.old_bank_account', 'b.old_bank_account_name', 'b.note', 'b.status',
                'b.admin_note', 'b.reviewed_at', 'b.created_at',
                's.name as shop_name', 's.contact_name', 's.contact_phone', 's.address as shop_address',
                's.district as shop_district', 'u.login as owner_login', 'u.role as shop_role',
                's.bank_name as current_bank_name', 's.bank_account as current_bank_account',
                's.bank_account_name as current_bank_account_name', 'a.first_name as reviewer_name')
            ->orderByDesc('b.id')->limit(200);
        return response()->json(['status' => true, 'data' => $rows->get()]);
    }

    /// POST /admin/api/bank-requests/{id}/approve   [admin_note]
    /// Дэлгүүрийн дансыг шинэчилж, дэлгүүрт мэдэгдэл илгээнэ.
    function approveBank($id)
    {
        return $this->review($id, true);
    }

    /// POST /admin/api/bank-requests/{id}/reject   admin_note (шалтгаан, заавал)
    function rejectBank($id)
    {
        return $this->review($id, false);
    }

    private function review($id, bool $approve)
    {
        $rules = ['admin_note' => ($approve ? 'nullable' : 'required') . '|max:255'];
        if ($error = $this->validate_($rules)) return $error;

        $result = DB::transaction(function () use ($id, $approve) {
            // Давхар дарахаас сэргийлж мөрийг түгжинэ
            $req = DB::table('shop_bank_requests')->where('id', $id)->lockForUpdate()->first();
            if (!$req) return 'Хүсэлт олдсонгүй';
            if ($req->status !== 'pending') return 'Энэ хүсэлт аль хэдийн шийдэгдсэн байна';
            $shop = DB::table('shops')->where('id', $req->shop_id)->whereNull('deleted_at')->first();
            if (!$shop) return 'Дэлгүүр олдсонгүй';

            DB::table('shop_bank_requests')->where('id', $req->id)->update([
                'status' => $approve ? 'approved' : 'rejected',
                'admin_note' => trim((string) request('admin_note')) ?: null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            if ($approve) {
                DB::table('shops')->where('id', $shop->id)->update([
                    'bank_name' => $req->bank_name,
                    'bank_account' => $req->bank_account,
                    'bank_account_name' => $req->bank_account_name,
                ]);
            }
            DB::table('notifications')->insert([
                'user_id' => $shop->user_id,
                'type' => 'shop',
                'title' => $approve ? 'Данс солигдлоо' : 'Данс солих хүсэлт татгалзсан',
                'body' => $approve
                    ? "Таны данс {$req->bank_name} {$req->bank_account} болж шинэчлэгдлээ."
                    : 'Шалтгаан: ' . trim((string) request('admin_note')),
                'ref_type' => 'bank_request',
                'ref_id' => $req->id,
            ]);
            return null;
        });

        if ($result) {
            return response()->json(['status' => false, 'msg' => $result]);
        }
        return response()->json(['status' => true, 'msg' => $approve ? 'Данс шинэчлэгдлээ' : 'Татгалзлаа']);
    }

    private function shopRow($id)
    {
        $shop = DB::table('shops as s')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->where('s.id', $id)->whereNull('s.deleted_at')
            ->select('s.id', 's.name', 's.logo', 's.district', 's.address', 's.description', 's.contact_name',
                's.contact_phone', 's.status', 's.rating', 's.rating_count', 's.created_at',
                's.bank_name', 's.bank_account', 's.bank_account_name',
                'u.id as user_id', 'u.login as owner_login', 'u.role')
            ->first();
        if ($shop) {
            $shop->role = (int) $shop->role;
            $shop->pending_bank_request = DB::table('shop_bank_requests')->where('shop_id', $id)
                ->where('status', 'pending')->orderByDesc('id')
                ->select('id', 'bank_name', 'bank_account', 'bank_account_name', 'note', 'created_at')->first();
        }
        return $shop;
    }

    private function bankInput(): array
    {
        $data = [];
        foreach (self::BANK_FIELDS as $key) {
            $data[$key] = trim((string) request($key));
        }
        return $data;
    }

    private function bankChanged($shop, array $bank): bool
    {
        foreach (self::BANK_FIELDS as $key) {
            if ((string) $shop->$key !== $bank[$key]) return true;
        }
        return false;
    }

    private function validate_(array $rules)
    {
        $validator = Validator::make(request()->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Талбарыг зөв бөглөнө үү!',
            ]);
        }
        return null;
    }
}
