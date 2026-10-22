<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/// Админ вэбийн хуудсуудын өгөгдөл: /admin/api/*  (jwt middleware)
/// Идэвхтэй захиалга = pending | paid | shipped (delivered, cancelled биш)
class AdminController extends Controller
{
    const ACTIVE_ORDER_STATUSES = ['pending', 'paid', 'shipped'];

    /// GET /admin/api/dashboard
    function dashboard()
    {
        $activeOrders = DB::table('orders')->whereNull('deleted_at')
            ->whereIn('status', self::ACTIVE_ORDER_STATUSES);

        return response()->json([
            'status' => true,
            'data' => [
                'active_orders' => (clone $activeOrders)->count(),
                'active_amount' => (int) (clone $activeOrders)->sum('amount'),
                'delivered_orders' => DB::table('orders')->whereNull('deleted_at')->where('status', 'delivered')->count(),
                'shops' => DB::table('shops')->whereNull('deleted_at')->count(),
                'pending_shops' => DB::table('shops')->whereNull('deleted_at')->where('status', 'pending')->count(),
                'users' => DB::table('users')->whereNull('deleted_at')->where('role', 2)->count(),
                'open_requests' => DB::table('part_requests')->whereNull('deleted_at')->where('status', 'open')->count(),
                'recent_orders' => $this->orderQuery()
                    ->whereIn('o.status', self::ACTIVE_ORDER_STATUSES)->limit(5)->get(),
            ],
        ]);
    }

    /// GET /admin/api/orders?group=placed|delivered|closed   (шинэ нь эхэндээ)
    /// placed = захиалга өгөгдсөн (идэвхтэй), delivered = хүргэгдсэн, closed = цуцлагдсан
    function orders()
    {
        $groups = [
            'placed' => self::ACTIVE_ORDER_STATUSES,
            'delivered' => ['delivered'],
            'closed' => ['cancelled'],
        ];
        $rows = $this->orderQuery()->whereIn('o.status', $groups[request('group')] ?? self::ACTIVE_ORDER_STATUSES);
        if (request('status')) {
            $rows->where('o.status', request('status'));
        }
        return response()->json(['status' => true, 'data' => $rows->get()]);
    }

    /// GET /admin/api/requests   санал авч буй (open) сэлбэгийн хүсэлтүүд
    function requests()
    {
        $rows = DB::table('part_requests as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->whereNull('r.deleted_at')
            ->where('r.status', request('status', 'open'))
            ->select('r.id', 'r.title', 'r.position', 'r.condition', 'r.location', 'r.status', 'r.created_at',
                'u.login as customer_login', 'u.first_name as customer_name',
                DB::raw('(select count(*) from offers f where f.request_id = r.id and f.deleted_at is null) as offers_count'))
            ->orderByDesc('r.id');
        return response()->json(['status' => true, 'data' => $rows->get()]);
    }

    /// GET /admin/api/requests/{id}   хүсэлтийн дэлгэрэнгүй: машин, зураг, ирсэн саналууд
    function requestDetail($id)
    {
        $request = DB::table('part_requests as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('parts as p', 'p.id', '=', 'r.part_id')
            ->where('r.id', $id)->whereNull('r.deleted_at')
            ->select('r.id', 'r.title', 'r.position', 'r.condition', 'r.note', 'r.location', 'r.status', 'r.created_at',
                'r.car_id', 'p.name as part_name', 'u.login as customer_login', 'u.first_name as customer_name')
            ->first();
        if (!$request) {
            return response()->json(['status' => false, 'msg' => 'Хүсэлт олдсонгүй']);
        }

        $request->car = $request->car_id ? DB::table('cars')->where('id', $request->car_id)
            ->select('name', 'year', 'frame', 'engine', 'plate_number', 'vin')->first() : null;
        $request->photos = DB::table('request_photos')->where('request_id', $id)->whereNull('deleted_at')->pluck('path');
        $request->offers = DB::table('offers as f')
            ->leftJoin('shops as s', 's.id', '=', 'f.shop_id')
            ->where('f.request_id', $id)->whereNull('f.deleted_at')
            ->select('f.id', 'f.price', 'f.condition', 'f.warranty', 'f.note', 'f.images', 'f.status', 'f.created_at',
                's.name as shop_name', 's.contact_phone as shop_phone')
            ->orderBy('f.price')->get()
            ->map(function ($o) {
                $o->images = $o->images ? (json_decode($o->images, true) ?: []) : [];
                return $o;
            });

        return response()->json(['status' => true, 'data' => $request]);
    }

    /// GET /admin/api/orders/{id}   захиалгын дэлгэрэнгүй: хэрэглэгч, дэлгүүр, хүсэлт, санал, хүргэлтийн хаяг
    function orderDetail($id)
    {
        // Дансны багана нэмэгдээгүй (migration ажиллаагүй) үед ч алдаагүй ажиллана
        $bank = Schema::hasColumn('shops', 'bank_account')
            ? ['s.bank_name', 's.bank_account', 's.bank_account_name'] : [];

        $order = DB::table('orders as o')
            ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->leftJoin('shops as s', 's.id', '=', 'o.shop_id')
            ->leftJoin('offers as f', 'f.id', '=', 'o.offer_id')
            ->leftJoin('part_requests as r', 'r.id', '=', 'f.request_id')
            ->leftJoin('addresses as a', 'a.id', '=', 'o.address_id')
            ->where('o.id', $id)->whereNull('o.deleted_at')
            ->select('o.id', DB::raw("concat('#', lpad(o.id, 5, '0')) as no"), 'o.amount', 'o.status', 'o.payment_status', 'o.created_at',
                'u.login as customer_login', 'u.first_name as customer_name', 'u.email as customer_email',
                's.name as shop_name', 's.address as shop_address', 's.contact_name as shop_contact', 's.contact_phone as shop_phone',
                'r.id as request_id', 'r.title as part_title', 'r.position', 'r.condition as request_condition', 'r.note as request_note',
                'r.car_id', 'f.price as offer_price', 'f.condition as offer_condition', 'f.warranty', 'f.note as offer_note', 'f.images',
                'a.title as address_title', 'a.detail as address_detail', ...$bank)
            ->first();
        if (!$order) {
            return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        }

        $order->images = $order->images ? (json_decode($order->images, true) ?: []) : [];
        $order->car = $order->car_id ? DB::table('cars')->where('id', $order->car_id)
            ->select('name', 'year', 'frame', 'engine', 'plate_number', 'vin')->first() : null;
        $order->photos = $order->request_id
            ? DB::table('request_photos')->where('request_id', $order->request_id)->whereNull('deleted_at')->pluck('path') : [];

        return response()->json(['status' => true, 'data' => $order]);
    }

    /// GET /admin/api/reports/shops?from=YYYY-MM-DD&to=YYYY-MM-DD   дэлгүүр тус бүрийн тайлан
    /// Огноо нь захиалга/саналын үүссэн огноогоор шүүгдэнэ (хоосон бол бүх хугацаа).
    /// sales = төлөгдсөн, цуцлагдаагүй захиалгын дүн.
    function shopReport()
    {
        $from = request('from') ? request('from') . ' 00:00:00' : null;
        $to = request('to') ? request('to') . ' 23:59:59' : null;

        // захиалга/санал дэд query-ийн огнооны нөхцөл + binding
        $range = function (string $col) use ($from, $to) {
            $sql = '';
            $bindings = [];
            if ($from) {
                $sql .= " and $col >= ?";
                $bindings[] = $from;
            }
            if ($to) {
                $sql .= " and $col <= ?";
                $bindings[] = $to;
            }
            return [$sql, $bindings];
        };
        [$oSql, $oBind] = $range('o.created_at');
        [$fSql, $fBind] = $range('f.created_at');

        $order = fn(string $extra) => "(select count(*) from orders o where o.shop_id = s.id and o.deleted_at is null $extra $oSql)";
        $sales = "(select coalesce(sum(o.amount), 0) from orders o where o.shop_id = s.id and o.deleted_at is null"
            . " and o.payment_status = 'paid' and o.status != 'cancelled' $oSql)";
        $offer = fn(string $extra) => "(select count(*) from offers f where f.shop_id = s.id and f.deleted_at is null $extra $fSql)";

        $rows = DB::table('shops as s')
            ->whereNull('s.deleted_at')
            ->selectRaw(
                's.id, s.name, s.district, s.status, s.rating, s.rating_count, '
                . $order('') . ' as orders_total, '
                . $order("and o.status in ('pending','paid','shipped')") . ' as orders_active, '
                . $order("and o.status = 'delivered'") . ' as orders_delivered, '
                . $order("and o.status = 'cancelled'") . ' as orders_cancelled, '
                . $sales . ' as sales, '
                . $offer('') . ' as offers_sent, '
                . $offer("and f.status = 'accepted'") . ' as offers_accepted, '
                . '(select count(*) from shop_products p where p.shop_id = s.id and p.deleted_at is null) as products_count',
                // placeholder-ууд дарааллаараа: total, active, delivered, cancelled, sales, offers_sent, offers_accepted
                array_merge($oBind, $oBind, $oBind, $oBind, $oBind, $fBind, $fBind)
            )
            ->orderByDesc('sales')->orderBy('s.name')
            ->get();

        return response()->json(['status' => true, 'data' => $rows]);
    }

    /// GET /admin/api/shops   дэлгүүрүүдийн мэдээлэл
    function shops()
    {
        $rows = DB::table('shops as s')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->whereNull('s.deleted_at')
            ->select('s.id', 's.name', 's.logo', 's.district', 's.address', 's.contact_name', 's.contact_phone',
                's.rating', 's.rating_count', 's.status', 's.created_at', 'u.login as owner_login',
                DB::raw('(select count(*) from shop_products p where p.shop_id = s.id and p.deleted_at is null) as products_count'),
                DB::raw("(select count(*) from orders o where o.shop_id = s.id and o.deleted_at is null and o.status in ('pending','paid','shipped')) as active_orders"))
            ->orderByDesc('s.id');
        if (request('status')) {
            $rows->where('s.status', request('status'));
        }
        return response()->json(['status' => true, 'data' => $rows->get()]);
    }

    private function orderQuery()
    {
        return DB::table('orders as o')
            ->leftJoin('shops as s', 's.id', '=', 'o.shop_id')
            ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->leftJoin('offers as f', 'f.id', '=', 'o.offer_id')
            ->leftJoin('part_requests as r', 'r.id', '=', 'f.request_id')
            ->whereNull('o.deleted_at')
            ->select('o.id', DB::raw("concat('#', lpad(o.id, 5, '0')) as no"), 'o.amount', 'o.status', 'o.payment_status',
                'o.address_id', 'o.created_at', 's.name as shop_name', 'u.login as customer_login',
                'u.first_name as customer_name', 'r.title as part_title')
            ->orderByDesc('o.id');
    }
}
