<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/// Дэлгүүрийн тал: ирсэн хүсэлтүүд ба үнийн санал илгээх: /api/shop/*
/// Зөвхөн дэлгүүрийн эрхтэй (role 3) хэрэглэгч ашиглана.
class ShopRequestController extends Controller
{
    /// GET /api/shop/requests?tab=new|sent
    ///  new  — санал өгөөгүй, нээлттэй (open) хүсэлтүүд (өөрийнх нь хүсэлтийг оруулахгүй)
    ///  sent — миний санал илгээсэн хүсэлтүүд (my_offer-тэй)
    function requests()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $sent = request('tab') === 'sent';

        $query = DB::table('part_requests as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('cars as c', 'c.id', '=', 'r.car_id')
            ->leftJoin('addresses as a', function ($join) {
                $join->on('a.user_id', '=', 'r.user_id')->where('a.is_default', 1)->whereNull('a.deleted_at');
            })
            ->leftJoin('offers as f', function ($join) use ($shop) {
                $join->on('f.request_id', '=', 'r.id')->where('f.shop_id', $shop->id)->whereNull('f.deleted_at');
            })
            ->whereNull('r.deleted_at')
            ->select(
                'r.id', 'r.title', 'r.condition', 'r.note', 'r.status', 'r.created_at',
                'c.name as car', 'c.year as car_year', 'c.frame as car_frame', 'c.engine as car_engine', 'c.vin as car_vin',
                'u.first_name as customer', 'a.detail as location',
                'f.id as offer_id', 'f.price as offer_price', 'f.status as offer_status'
            )->orderByDesc('r.id')->limit(100);

        $this->applyKind($query, $user, 'r.title');

        if ($sent) {
            $query->whereNotNull('f.id');
        } else {
            $query->where('r.status', 'open')->whereNull('f.id')->where('r.user_id', '!=', $user->id);
        }
        $rows = $query->get();

        $photos = DB::table('request_photos')->whereIn('request_id', $rows->pluck('id'))
            ->whereNull('deleted_at')->orderBy('id')->get()->groupBy('request_id');

        $data = $rows->map(function ($r) use ($photos) {
            return [
                'id' => $r->id,
                'title' => $r->title,
                'car' => $r->car,
                'car_info' => [
                    'year' => $r->car_year,
                    'frame' => $r->car_frame,
                    'engine' => $r->car_engine,
                    'vin' => $r->car_vin,
                ],
                'condition' => $r->condition,
                'note' => $r->note,
                'status' => $r->status,
                'customer' => $r->customer,
                'location' => $r->location,
                'photos' => ($photos[$r->id] ?? collect())->pluck('path')->values(),
                'my_offer' => $r->offer_id ? [
                    'id' => $r->offer_id,
                    'price' => (int) $r->offer_price,
                    'status' => $r->offer_status,
                ] : null,
                'created_at' => Carbon::parse($r->created_at)->toIso8601String(),
            ];
        })->values();

        return response()->json(['status' => true, 'data' => $data]);
    }

    /// POST /api/shop/offer   request_id, price, [condition(new|used), warranty, note, images[] — барааны зураг]
    function offer()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $validator = Validator::make(request()->all(), [
            'request_id' => 'required|integer',
            'price' => 'required|integer|min:1',
            'condition' => 'nullable|in:new,used',
            'warranty' => 'nullable|max:80',
            'note' => 'nullable|max:500',
            'images' => 'nullable|array|max:5',
            'images.*' => 'string|max:255',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Үнээ зөв оруулна уу',
            ]);
        }

        $req = DB::table('part_requests')->where('id', request('request_id'))->whereNull('deleted_at')->first();
        if (!$req || $req->status !== 'open') {
            return response()->json(['status' => false, 'msg' => 'Энэ хүсэлт хаагдсан эсвэл олдсонгүй']);
        }
        $isRepairRequest = strpos($req->title, self::REPAIR_PREFIX) === 0;
        if ($isRepairRequest !== ((int) $user->role === AuthApiController::ROLE_REPAIR)) {
            return response()->json(['status' => false, 'msg' => 'Энэ төрлийн хүсэлтэд санал өгөх боломжгүй']);
        }
        if ((int) $req->user_id === (int) $user->id) {
            return response()->json(['status' => false, 'msg' => 'Өөрийн хүсэлтэд санал өгөх боломжгүй']);
        }
        if (DB::table('offers')->where('request_id', $req->id)->where('shop_id', $shop->id)->whereNull('deleted_at')->exists()) {
            return response()->json(['status' => false, 'msg' => 'Та энэ хүсэлтэд санал илгээсэн байна']);
        }

        DB::transaction(function () use ($req, $shop) {
            $offer = [
                'request_id' => $req->id,
                'shop_id' => $shop->id,
                'price' => request('price'),
                'condition' => request('condition') ?: 'new',
                'warranty' => trim((string) request('warranty')) ?: null,
                'note' => trim((string) request('note')) ?: null,
                'status' => 'sent',
            ];
            // `images` багана migration ажиллахаас өмнө байхгүй байж болно
            $images = array_map(function ($url) {
                $path = parse_url(trim($url), PHP_URL_PATH) ?: $url;
                return '/' . ltrim($path, '/');
            }, (array) request('images', []));
            if ($images && Schema::hasColumn('offers', 'images')) {
                $offer['images'] = json_encode($images, JSON_UNESCAPED_UNICODE);
            }
            DB::table('offers')->insert($offer);
            // Хүсэлт илгээгчид мэдэгдэл үүсгэнэ.
            DB::table('notifications')->insert([
                'user_id' => $req->user_id,
                'type' => 'offer',
                'title' => 'Шинэ санал ирлээ',
                'body' => '"' . $req->title . '" хүсэлтэд ' . $shop->name . ' санал ирүүллээ.',
                'ref_type' => 'request',
                'ref_id' => $req->id,
            ]);
        });

        return response()->json(['status' => true, 'msg' => 'Санал амжилттай илгээгдлээ']);
    }

    /// GET /api/shop/report?period=today|week|month
    /// Хариу: {status, data:{requests, offers, orders, revenue, top:[{title,count}]}}
    ///  requests — тухайн хугацаанд ирсэн хүсэлт (өөрийнхөөс бусад), offers — миний илгээсэн санал,
    ///  orders — миний захиалга (цуцлагдсанаас бусад), revenue — төлөгдсөн захиалгын дүн,
    ///  top — хамгийн их ирсэн хүсэлтийн нэрс.
    function report()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $start = match (request('period')) {
            'today' => Carbon::today(),
            'month' => Carbon::today()->subDays(29),
            default => Carbon::today()->subDays(6),
        };

        $requests = DB::table('part_requests')->whereNull('deleted_at')
            ->where('created_at', '>=', $start)->where('user_id', '!=', $user->id);
        $this->applyKind($requests, $user, 'title');

        $orders = DB::table('orders')->whereNull('deleted_at')
            ->where('shop_id', $shop->id)->where('created_at', '>=', $start)->where('status', '!=', 'cancelled');

        $top = (clone $requests)->select('title', DB::raw('COUNT(*) as n'))
            ->groupBy('title')->orderByDesc('n')->limit(4)->get()
            ->map(function ($r) {
                return ['title' => $r->title, 'count' => (int) $r->n];
            })->values();

        return response()->json(['status' => true, 'data' => [
            'requests' => (clone $requests)->count(),
            'offers' => DB::table('offers')->whereNull('deleted_at')
                ->where('shop_id', $shop->id)->where('created_at', '>=', $start)->count(),
            'orders' => (clone $orders)->count(),
            'revenue' => (int) (clone $orders)->where('payment_status', 'paid')->sum('amount'),
            'top' => $top,
        ]]);
    }

    /// GET /api/shop/orders   миний дэлгүүрт ирсэн захиалгууд (шинэ нь эхэндээ)
    /// Хариу: {status, data:[{id,no,status,payment_status,amount,title,car,customer,phone,delivery,address,created_at}]}
    function orders()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;
        return $this->ordersResponse($shop->id);
    }

    /// POST /api/shop/order/status   id, status(shipped|delivered)
    /// paid → shipped → delivered. Дараалал алгасахыг зөвшөөрөхгүй.
    function orderStatus()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $order = DB::table('orders')->where('id', request('id'))->where('shop_id', $shop->id)
            ->whereNull('deleted_at')->first();
        if (!$order) {
            return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        }
        $next = ['paid' => 'shipped', 'shipped' => 'delivered'];
        $to = request('status');
        if (($next[$order->status] ?? null) !== $to) {
            return response()->json(['status' => false, 'msg' => 'Энэ төлөвт шилжүүлэх боломжгүй']);
        }

        DB::transaction(function () use ($order, $to) {
            DB::table('orders')->where('id', $order->id)->update(['status' => $to]);
            $title = $to === 'shipped' ? 'Захиалга хүргэлтэнд гарлаа' : 'Захиалга хүргэгдлээ';
            DB::table('notifications')->insert([
                'user_id' => $order->user_id,
                'type' => 'order',
                'title' => $title,
                'body' => 'Таны #' . str_pad($order->id, 5, '0', STR_PAD_LEFT) . ' дугаартай захиалгын төлөв шинэчлэгдлээ.',
                'ref_type' => 'order',
                'ref_id' => $order->id,
            ]);
        });
        return $this->ordersResponse($shop->id, 'Төлөв шинэчлэгдлээ');
    }

    private function ordersResponse($shopId, $msg = null)
    {
        $rows = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->leftJoin('offers as f', 'f.id', '=', 'o.offer_id')
            ->leftJoin('part_requests as r', 'r.id', '=', 'f.request_id')
            ->leftJoin('cars as c', 'c.id', '=', 'r.car_id')
            ->leftJoin('addresses as a', 'a.id', '=', 'o.address_id')
            ->where('o.shop_id', $shopId)->whereNull('o.deleted_at')
            ->orderByDesc('o.id')->limit(100)
            ->select(
                'o.id', 'o.status', 'o.payment_status', 'o.amount', 'o.address_id', 'o.created_at',
                'u.first_name as customer', 'u.phone', 'r.title', 'c.name as car', 'a.detail as address'
            )->get();

        $data = $rows->map(function ($o) {
            return [
                'id' => $o->id,
                'no' => '#' . str_pad($o->id, 5, '0', STR_PAD_LEFT),
                'status' => $o->status,
                'payment_status' => $o->payment_status,
                'amount' => (int) $o->amount,
                'title' => $o->title,
                'car' => $o->car,
                'customer' => $o->customer,
                'phone' => $o->phone,
                'delivery' => $o->address_id !== null,
                'address' => $o->address,
                'created_at' => Carbon::parse($o->created_at)->toIso8601String(),
            ];
        })->values();

        return response()->json(['status' => true, 'msg' => $msg, 'data' => $data]);
    }

    /// Засварын хүсэлт: гарчиг нь "Засвар:"-аар эхэлнэ (апп: Авто засвар таб).
    const REPAIR_PREFIX = 'Засвар:';

    /// Засварын газар зөвхөн засварын хүсэлтийг, дэлгүүр зөвхөн сэлбэгийн хүсэлтийг харна.
    private function applyKind($query, $user, $column)
    {
        return (int) $user->role === AuthApiController::ROLE_REPAIR
            ? $query->where($column, 'like', self::REPAIR_PREFIX . '%')
            : $query->where($column, 'not like', self::REPAIR_PREFIX . '%');
    }

    /// [user, shop, error response] — дэлгүүрийн эрхтэй, дэлгүүр нь бүртгэлтэй эсэхийг шалгана.
    private function shop()
    {
        $user = auth()->user();
        if (!$user) {
            return [null, null, response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401)];
        }
        if (!in_array((int) $user->role, AuthApiController::BUSINESS_ROLES, true)) {
            return [null, null, response()->json(['status' => false, 'msg' => 'Дэлгүүр эсвэл засварын газрын эрх шаардлагатай'])];
        }
        $shop = DB::table('shops')->where('user_id', $user->id)->whereNull('deleted_at')->first();
        if (!$shop) {
            return [null, null, response()->json(['status' => false, 'msg' => 'Дэлгүүрийн мэдээлэл олдсонгүй'])];
        }
        return [$user, $shop, null];
    }
}
