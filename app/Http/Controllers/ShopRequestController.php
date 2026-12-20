<?php

namespace App\Http\Controllers;

use App\Support\Blocks;
use App\Support\OrderFlow;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/// Дэлгүүрийн тал: ирсэн хүсэлтүүд ба үнийн санал илгээх: /api/shop/*
/// Дэлгүүр (role 3) ба засварын газар (role 5) хоёулаа ашиглана. Аль ч төрлийн
/// бизнес бүх нээлттэй хүсэлтийг харж, санал өгч болно.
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
            // Блокоор холбогдсон хэрэглэгчийн хүсэлт харагдахгүй
            ->whereNotIn('r.user_id', Blocks::hiddenFor((int) $user->id))
            ->select(
                'r.id', 'r.title', 'r.condition', 'r.note', 'r.status', 'r.created_at',
                'c.name as car', 'c.year as car_year', 'c.frame as car_frame', 'c.engine as car_engine', 'c.vin as car_vin',
                'u.first_name as customer', 'a.detail as location',
                'f.id as offer_id', 'f.price as offer_price', 'f.status as offer_status'
            )->orderByDesc('r.id')->limit(100);

        // Бүртгэлтэй бүх бизнес (дэлгүүр + засварын газар) бүх нээлттэй хүсэлтийг
        // харна: хүсэлт үүсэхэд бүгдэд мэдэгдэл очдог тул төрлөөр шүүхгүй.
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
        if ((int) $req->user_id === (int) $user->id) {
            return response()->json(['status' => false, 'msg' => 'Өөрийн хүсэлтэд санал өгөх боломжгүй']);
        }
        if (DB::table('offers')->where('request_id', $req->id)->where('shop_id', $shop->id)->whereNull('deleted_at')->exists()) {
            return response()->json(['status' => false, 'msg' => 'Та энэ хүсэлтэд санал илгээсэн байна']);
        }
        // Хэрэглэгч төлбөрөө дэлгүүрийн данс руу шууд шилжүүлдэг тул дансгүй бол санал өгөхгүй.
        // Дэлгүүрийн шалгагчийн данс (role 7) дансгүй ч санал илгээж болно.
        if ((int) $user->role !== AuthApiController::ROLE_SHOP_TESTER && !OrderFlow::hasBank($shop)) {
            return response()->json([
                'status' => false,
                'code' => 'bank_required',
                'msg' => 'Таны банкны данс бүртгэгдээгүй байна. Дэлгүүрийн мэдээлэл хэсгээс данс бүртгүүлэх хүсэлт илгээнэ үү',
            ]);
        }

        // Тест дэлгүүрийн мөр үүсээгүй (shop_id=0) бол санал илгээхгүй:
        // offers.shop_id FK зөрчихөөс сэргийлнэ.
        if (!(int) $shop->id) {
            return response()->json(['status' => false, 'msg' => 'Дэлгүүрийн мэдээлэл олдсонгүй']);
        }

        if (Blocks::between((int) $user->id, (int) $req->user_id)) {
            return response()->json(['status' => false, 'msg' => 'Энэ хүсэлтэд санал илгээх боломжгүй']);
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
                'body' => '"' . $req->title . '" хүсэлтэд шинэ үнийн санал ирлээ.',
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
    /// Хариу: {status, data:[{id,no,status,payment_status,reference_code,receipt_url,paid_at,amount,title,car,customer,phone,delivery,address,created_at}]}
    function orders()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;
        return $this->ordersResponse($shop->id);
    }

    /// POST /api/shop/order/confirm-paid   id   — дэлгүүр төлбөрөө хүлээн авснаа баталгаажуулна.
    /// paid_by_user (эсвэл disputed) → confirmed_paid. Хэрэглэгчид мэдэгдэл очно.
    function confirmPaid()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $order = DB::table('orders')->where('id', request('id'))->where('shop_id', $shop->id)
            ->whereNull('deleted_at')->first();
        if (!$order) {
            return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        }
        if (!OrderFlow::can('shop', $order->status, OrderFlow::CONFIRMED_PAID)) {
            return response()->json(['status' => false, 'msg' => 'Энэ төлөвт шилжүүлэх боломжгүй']);
        }

        $ok = DB::transaction(function () use ($user, $order) {
            if (!OrderFlow::change($order, OrderFlow::CONFIRMED_PAID, $user->id)) return false;
            OrderFlow::notify($order->user_id, 'Төлбөр баталгаажлаа',
                'Дэлгүүр ' . OrderFlow::no($order->id) . ' захиалгын төлбөрийг хүлээн авлаа. Бараагаа авсны дараа баталгаажуулна уу.',
                $order->id, 'payment');
            return true;
        });
        if (!$ok) {
            return response()->json(['status' => false, 'msg' => 'Захиалгын төлөв өөрчлөгдсөн байна. Дахин оролдоно уу']);
        }
        return $this->ordersResponse($shop->id, 'Төлбөр хүлээн авснаа баталгаажууллаа');
    }

    /// POST /api/shop/order/status   id, status(shipped|delivered)
    /// Шинэ урсгал: confirmed_paid → shipped (зөвхөн хүргэлттэй захиалга).
    /// Хуучин урсгал: paid → shipped → delivered. Дараалал алгасахыг зөвшөөрөхгүй.
    function orderStatus()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $order = DB::table('orders')->where('id', request('id'))->where('shop_id', $shop->id)
            ->whereNull('deleted_at')->first();
        if (!$order) {
            return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        }
        $to = request('status');

        // Шинэ урсгал: төлбөр баталгаажсан захиалгыг хүргэлтэнд гаргана.
        if ($order->status === OrderFlow::CONFIRMED_PAID) {
            if ($to !== OrderFlow::SHIPPED || !OrderFlow::can('shop', $order->status, $to)) {
                return response()->json(['status' => false, 'msg' => 'Энэ төлөвт шилжүүлэх боломжгүй']);
            }
            if (empty($order->address_id)) {
                return response()->json(['status' => false, 'msg' => 'Очиж авах захиалгыг хүргэлтэнд гаргах боломжгүй']);
            }

            $ok = DB::transaction(function () use ($user, $order) {
                if (!OrderFlow::change($order, OrderFlow::SHIPPED, $user->id)) return false;
                OrderFlow::notify(
                    $order->user_id,
                    'Бараа хүргэлтэнд гарлаа',
                    'Таны ' . OrderFlow::no($order->id) . ' захиалга хүргэлтэнд гарлаа. '
                        . 'Хүлээн авсны дараа "Бараагаа авлаа" дарж баталгаажуулна уу.',
                    $order->id
                );
                return true;
            });
            if (!$ok) {
                return response()->json(['status' => false, 'msg' => 'Захиалгын төлөв өөрчлөгдсөн байна. Дахин оролдоно уу']);
            }
            return $this->ordersResponse($shop->id, 'Хүргэлтэнд гарлаа');
        }

        // Хуучин урсгал: paid → shipped → delivered.
        $next = ['paid' => 'shipped', 'shipped' => 'delivered'];
        if (($next[$order->status] ?? null) !== $to) {
            return response()->json(['status' => false, 'msg' => 'Энэ төлөвт шилжүүлэх боломжгүй']);
        }

        DB::transaction(function () use ($user, $order, $to) {
            DB::table('orders')->where('id', $order->id)->update(['status' => $to]);
            OrderFlow::log($order->id, $order->status, $to, $user->id);
            $shipped = $to === 'shipped';
            $title = $shipped ? 'Бараа хүргэлтэнд гарлаа' : 'Бараа хүргэгдлээ';
            $body = $shipped
                ? 'Таны ' . OrderFlow::no($order->id) . ' захиалга хүргэлтэнд гарлаа. Хүлээн авсны дараа баталгаажуулна уу.'
                : 'Таны ' . OrderFlow::no($order->id) . ' захиалга хүргэгдлээ.';
            OrderFlow::notify($order->user_id, $title, $body, $order->id);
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
                'o.reference_code', 'o.receipt_url', 'o.paid_at',
                'u.first_name as customer', 'u.phone', 'r.title', 'c.name as car', 'a.detail as address'
            )->get();

        $data = $rows->map(function ($o) {
            return [
                'id' => $o->id,
                'no' => '#' . str_pad($o->id, 5, '0', STR_PAD_LEFT),
                'status' => $o->status,
                'payment_status' => $o->payment_status,
                'reference_code' => $o->reference_code,
                'receipt_url' => $o->receipt_url,
                'paid_at' => $o->paid_at ? Carbon::parse($o->paid_at)->toIso8601String() : null,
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

    /// [user, shop, error response] — дэлгүүрийн эрхтэй, дэлгүүр нь бүртгэлтэй эсэхийг шалгана.
    /// Role 7 (дэлгүүрийн шалгагч) дансанд shops мөр үүсээгүй байж болно: тэр
    /// тохиолдолд бодит shop мөр үүсгэнэ (insertGetId). Бүтэлгүй бол хуурамч shop
    /// үүсгэнэ — энэ тохиолдолд offer() нь shop_id=0-оор insert хийхээс сэргийлнэ.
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
        if (!$shop && (int) $user->role === AuthApiController::ROLE_SHOP_TESTER) {
            // Тест дэлгүүрын бодит мөр үүсгэнэ: шалгагчийн данс хүсэлтийг харж,
            // санал илгээх боломжтой болно (offers.shop_id FK хангана).
            $name = trim((string) ($user->first_name ?? '')) ?: ('Дэлгүүр ' . $user->phone);
            try {
                $shopId = DB::table('shops')->insertGetId([
                    'user_id' => $user->id,
                    'name' => $name,
                    'address' => null,
                    'contact_name' => $name,
                    'contact_phone' => (string) $user->phone,
                    'status' => 'active',
                ]);
                $shop = DB::table('shops')->where('id', $shopId)->whereNull('deleted_at')->first();
            } catch (\Throwable $e) {
                // Давхар үүсгэсэн бол үүссэн мөрийг дахин уншина.
                report($e);
                $shop = DB::table('shops')->where('user_id', $user->id)->whereNull('deleted_at')->first();
            }
            if (!$shop) {
                $shop = (object) ['id' => 0, 'user_id' => $user->id, 'name' => $name, 'bank_name' => '', 'bank_account' => '', 'bank_account_name' => ''];
            }
        }
        if (!$shop) {
            return [null, null, response()->json(['status' => false, 'msg' => 'Дэлгүүрийн мэдээлэл олдсонгүй'])];
        }
        return [$user, $shop, null];
    }
}
