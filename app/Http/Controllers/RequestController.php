<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

        DB::transaction(function () use ($user, $carId) {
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
        });

        return $this->respond($user->id, 'Хүсэлт амжилттай илгээгдлээ');
    }

    /// GET /api/request/offers?request_id=ID   тухайн хүсэлтэд ирсэн үнийн саналууд + саналыг илгээсэн дэлгүүрийн мэдээлэл
    /// Хариу: {status, data:{request:{id,title,car,status}, offers:[{id,price,condition,warranty,note,status,
    ///         shop:{id,name,logo,district,address,phone,lat,lng,rating,rating_count}, created_at}]}}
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

        $offers = DB::table('offers as f')
            ->join('shops as s', 's.id', '=', 'f.shop_id')
            ->leftJoin('users as su', 'su.id', '=', 's.user_id')
            ->where('f.request_id', $request->id)->whereNull('f.deleted_at')
            ->whereIn('f.status', ['sent', 'accepted'])
            ->orderBy('f.price')
            ->select(array_merge([
                'f.id', 'f.price', 'f.condition', 'f.warranty', 'f.note', 'f.status', 'f.created_at',
                's.id as shop_id', 's.name as shop_name', 's.logo as shop_logo', 's.district', 's.address',
                's.rating', 's.rating_count', 'su.phone as shop_phone',
            ],
                Schema::hasColumn('offers', 'images') ? ['f.images'] : [],
                // `shops.lat`, `shops.lng` багана migration ажиллахаас өмнө байхгүй байж болно
                Schema::hasColumn('shops', 'lat') ? ['s.lat as shop_lat', 's.lng as shop_lng'] : [],
                Schema::hasColumn('shops', 'contact_phone') ? ['s.contact_phone as shop_contact_phone'] : []
            ))->get()
            ->map(function ($o) {
                return [
                    'id' => $o->id,
                    'price' => (int) $o->price,
                    'condition' => $o->condition,
                    'warranty' => $o->warranty,
                    'note' => $o->note,
                    'status' => $o->status,
                    'images' => !empty($o->images) ? (json_decode($o->images, true) ?: []) : [],
                    'shop' => [
                        'id' => $o->shop_id,
                        'name' => $o->shop_name,
                        'logo' => $o->shop_logo,
                        'district' => $o->district,
                        'address' => $o->address,
                        'rating' => (float) $o->rating,
                        'rating_count' => (int) $o->rating_count,
                        // Дэлгүүрийн холбоо барих утас, байхгүй бол нэвтрэх утас
                        'phone' => !empty($o->shop_contact_phone) ? $o->shop_contact_phone : $o->shop_phone,
                        'lat' => isset($o->shop_lat) ? (float) $o->shop_lat : null,
                        'lng' => isset($o->shop_lng) ? (float) $o->shop_lng : null,
                    ],
                    'created_at' => Carbon::parse($o->created_at)->toIso8601String(),
                ];
            })->values();

        return response()->json(['status' => true, 'data' => [
            'request' => ['id' => $request->id, 'title' => $request->title, 'car' => $request->car, 'status' => $request->status],
            'offers' => $offers,
        ]]);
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
