<?php

namespace App\Http\Controllers;

use App\Support\Blocks;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/// Хэрэглэгчийн сэлбэгийн хүсэлт (`part_requests`, `request_photos`): /api/request/*
/// status: open | accepted | closed | cancelled. Үнийн санал (`offers`)-ийн тоог хамт буцаана.
class RequestController extends Controller
{
    /// GET /api/request/list   миний хүсэлтүүд (шинэ нь эхэндээ)
    function list()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        return $this->respond($user->id);
    }

    /// POST /api/request/create
    /// title, [car_id, condition(any|new|used), note, photos[] — /api/car-health/upload-оос ирсэн URL]
    function create()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $validator = Validator::make(request()->all(), [
            'title' => 'required|max:160',
            'car_id' => 'nullable|integer',
            'condition' => 'nullable|in:any,new,used',
            'note' => 'nullable|max:1000',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'string|max:255',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Хүсэлтийн мэдээллийг зөв бөглөнө үү',
            ]);
        }

        $carId = request('car_id');
        if ($carId && !DB::table('cars')->where('id', $carId)->where('user_id', $user->id)->whereNull('deleted_at')->exists()) {
            return response()->json(['status' => false, 'msg' => 'Машин олдсонгүй']);
        }

        $requestId = DB::transaction(function () use ($user, $carId) {
            $id = DB::table('part_requests')->insertGetId([
                'user_id' => $user->id,
                'car_id' => $carId ?: null,
                'title' => trim(request('title')),
                'condition' => request('condition') ?: 'any',
                'note' => trim((string) request('note')) ?: null,
                'status' => 'open',
            ]);
            foreach ((array) request('photos', []) as $url) {
                DB::table('request_photos')->insert([
                    'request_id' => $id,
                    'path' => $this->relativePath($url),
                ]);
            }
            return $id;
        });

        // Шинэ хүсэлтийг бүртгэлтэй бүх бизнест (дэлгүүр, засварын газар) мэдэгдэнэ.
        // Мэдэгдэл үүсгэхэд алдаа гарсан ч хүсэлт үүссэн хэвээр үлдэнэ.
        try {
            $this->notifyBusinesses($user->id, $requestId, trim(request('title')), $carId);
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->respond($user->id, 'Хүсэлт бүртгэлтэй бүх дэлгүүрт илгээгдлээ');
    }

    /// Хүсэлт үүсэхэд `shops` хүснэгтэд бүртгэлтэй бүх бизнесийн хэрэглэгчид мэдэгдэл
    /// үүсгэнэ. Хүсэлт илгээгчийг оролцуулахгүй; ref_type=request тул дарахад дэлгүүрийн
    /// самбарын "Ирсэн" таб руу шилжинэ.
    /// Дэлгүүрийн шалгагчийн данс (role 7) shops мөргүй байж болно: тэр
    /// тохиолдолд дансыг шууд нэмнэ.
    private function notifyBusinesses(int $userId, int $requestId, string $title, $carId)
    {
        $recipients = DB::table('users as u')
            ->join('shops as s', function ($join) {
                $join->on('s.user_id', '=', 'u.id')->whereNull('s.deleted_at');
            })
            ->whereNull('u.deleted_at')
            ->whereIn('u.role', AuthApiController::BUSINESS_ROLES)
            ->where('u.id', '!=', $userId)
            // Блокоор холбогдсон бизнест мэдэгдэл очихгүй
            ->whereNotIn('u.id', Blocks::hiddenFor($userId))
            ->distinct()
            ->pluck('u.id');

        // Role 7 дансанд shops мөр үүсээгүй байж болно — дансанд нь шууд мэдэгдэнэ.
        $testerIds = DB::table('users')
            ->where('role', AuthApiController::ROLE_SHOP_TESTER)
            ->whereNull('deleted_at')
            ->where('id', '!=', $userId)
            ->pluck('id');
        $recipients = $recipients->merge($testerIds)->unique()->values();
        if ($recipients->isEmpty()) {
            return;
        }

        $car = $carId
            ? DB::table('cars')->where('id', $carId)->select('name', 'year')->first()
            : null;
        $carLabel = trim(implode(' ', array_filter([$car->name ?? null, $car->year ?? null])));
        $body = '"' . $title . '"' . ($carLabel !== '' ? ' · ' . $carLabel : '');

        $now = now();
        $rows = $recipients->map(fn ($id) => [
            'user_id' => $id,
            'type' => 'request',
            'title' => 'Шинэ хүсэлт',
            'body' => $body,
            'ref_type' => 'request',
            'ref_id' => $requestId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        // Олон дэлгүүртэй үед нэг INSERT хэт том болохгүйн тулд хэсэглэнэ.
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('notifications')->insert($chunk);
        }
    }

    /// GET /api/request/offers?request_id=ID   тухайн хүсэлтэд ирсэн үнийн саналууд
    /// Хэрэглэгч санал сонгож баталгаажуулахаас өмнө дэлгүүрийн нэр, logo, утас, хаяг, байршлыг
    /// илгээхгүй: "Дэлгүүр A", рейтинг, борлуулалтын тоо л харагдана. Холбоо барих болон дансны
    /// мэдээлэл захиалга үүссэний дараа /api/order/detail-ээр ирнэ.
    /// Хариу: {status, data:{request:{id,title,car,status}, offers:[{id,price,condition,warranty,note,status,
    ///         images, order_id, shop:{name,rating,rating_count,sales_count}, created_at}]}}
    ///   shop.name — "Дэлгүүр A" (санал ирсэн дарааллаар), order_id — энэ саналаар үүссэн захиалга (байхгүй бол null)
    function offers()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $request = DB::table('part_requests as r')
            ->leftJoin('cars as c', 'c.id', '=', 'r.car_id')
            ->where('r.id', request('request_id'))->where('r.user_id', $user->id)->whereNull('r.deleted_at')
            ->select('r.id', 'r.title', 'r.status', 'c.name as car')->first();
        if (!$request) {
            return response()->json(['status' => false, 'msg' => 'Хүсэлт олдсонгүй']);
        }

        $rows = DB::table('offers as f')
            ->join('shops as s', 's.id', '=', 'f.shop_id')
            ->leftJoin('orders as o', function ($join) use ($user) {
                $join->on('o.offer_id', '=', 'f.id')->where('o.user_id', $user->id)->whereNull('o.deleted_at');
            })
            ->where('f.request_id', $request->id)->whereNull('f.deleted_at')
            ->whereIn('f.status', ['sent', 'accepted'])
            // Блоклосон дэлгүүрийн санал харагдахгүй
            ->whereNotIn('s.user_id', Blocks::hiddenFor((int) $user->id))
            ->orderBy('f.id')
            ->select(
                'f.id', 'f.price', 'f.condition', 'f.warranty', 'f.note', 'f.status', 'f.created_at', 'f.images',
                'f.shop_id', 's.rating', 's.rating_count', 'o.id as order_id',
                // Борлуулалтын тоо: дууссан захиалга (шинэ completed, хуучин delivered)
                DB::raw("(select count(*) from orders so where so.shop_id = s.id and so.deleted_at is null
                    and so.status in ('completed','delivered')) as sales_count")
            )->get();

        // "Дэлгүүр A, B, …" — санал ирсэн дарааллаар (үнээр эрэмбэлэхэд үсэг солигдохгүй).
        $offers = $rows->values()->map(function ($o, $i) {
            return [
                'id' => $o->id,
                'price' => (int) $o->price,
                'condition' => $o->condition,
                'warranty' => $o->warranty,
                'note' => $o->note,
                'status' => $o->status,
                'images' => !empty($o->images) ? (json_decode($o->images, true) ?: []) : [],
                'order_id' => $o->order_id,
                'shop' => [
                    'name' => 'Дэлгүүр ' . $this->alias($i),
                    'rating' => (float) $o->rating,
                    'rating_count' => (int) $o->rating_count,
                    'sales_count' => (int) $o->sales_count,
                ],
                'created_at' => Carbon::parse($o->created_at)->toIso8601String(),
            ];
        })->sortBy('price')->values();

        return response()->json(['status' => true, 'data' => [
            'request' => ['id' => $request->id, 'title' => $request->title, 'car' => $request->car, 'status' => $request->status],
            'offers' => $offers,
        ]]);
    }

    /// 0 → A, 25 → Z, 26 → AA …
    private function alias(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    private function respond($userId, $msg = null)
    {
        $requests = DB::table('part_requests as r')
            ->leftJoin('cars as c', 'c.id', '=', 'r.car_id')
            ->where('r.user_id', $userId)->whereNull('r.deleted_at')
            ->orderByDesc('r.id')->limit(100)
            ->select('r.id', 'r.title', 'r.condition', 'r.note', 'r.status', 'r.created_at', 'c.name as car')
            ->get();

        $ids = $requests->pluck('id');
        $photos = DB::table('request_photos')->whereIn('request_id', $ids)->whereNull('deleted_at')
            ->orderBy('id')->get()->groupBy('request_id');
        $offers = DB::table('offers')->whereIn('request_id', $ids)->whereNull('deleted_at')
            ->whereIn('status', ['sent', 'accepted'])
            ->select('request_id', DB::raw('COUNT(*) as n'))->groupBy('request_id')->pluck('n', 'request_id');

        $data = $requests->map(function ($r) use ($photos, $offers) {
            return [
                'id' => $r->id,
                'title' => $r->title,
                'car' => $r->car,
                'condition' => $r->condition,
                'note' => $r->note,
                'status' => $r->status,
                'photos' => ($photos[$r->id] ?? collect())->pluck('path')->values(),
                'offers_count' => (int) ($offers[$r->id] ?? 0),
                'created_at' => Carbon::parse($r->created_at)->toIso8601String(),
            ];
        })->values();

        return response()->json(['status' => true, 'msg' => $msg, 'data' => $data]);
    }

    /// Бүтэн URL-ээс домэйныг хасаж "/uploads/xxx.jpg" хэлбэрээр хадгална.
    private function relativePath($url)
    {
        $path = parse_url(trim($url), PHP_URL_PATH) ?: $url;
        return '/' . ltrim($path, '/');
    }

    private function unauthorized()
    {
        return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
    }
}
