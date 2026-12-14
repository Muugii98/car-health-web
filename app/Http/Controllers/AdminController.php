<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/// Админ вэбийн хуудсуудын өгөгдөл: /admin/api/*  (jwt middleware)
/// Идэвхтэй захиалга = pending | paid | shipped | paid_by_user | confirmed_paid | disputed
/// Дууссан = delivered (хуучин урсгал) | completed (шууд шилжүүлэг). Цуцлагдсан = cancelled.
class AdminController extends Controller
{
    const ACTIVE_ORDER_STATUSES = ['pending', 'paid', 'shipped', 'paid_by_user', 'confirmed_paid', 'disputed'];
    const DONE_ORDER_STATUSES = ['delivered', 'completed'];

    /// GET /admin/api/dashboard
    /// Админ: нийт дэлгүүрийн тоо, топ 10 борлуулалт, төлбөр орсон дэлгүүрүүд.
    /// Дэлгүүр / засварын газар (role 3 | 5) нэвтэрсэн бол ижил бүтэцтэй,
    /// гэхдээ зөвхөн өөрийн дэлгүүрийн мэдээлэл буцна.
    function dashboard()
    {
        $shopId = $this->ownShopId();
        $isShop = $shopId !== null;

        $orders = DB::table('orders')->whereNull('deleted_at');
        if ($isShop) {
            $orders->where('shop_id', $shopId);
        }
        $active = (clone $orders)->whereIn('status', self::ACTIVE_ORDER_STATUSES);
        $paid = (clone $orders)->where('payment_status', 'paid')->where('status', '!=', 'cancelled');

        return response()->json([
            'status' => true,
            'data' => [
                'is_shop' => $isShop,
                'active_orders' => (clone $active)->count(),
                'active_amount' => (int) (clone $active)->sum('amount'),
                'delivered_orders' => (clone $orders)->whereIn('status', self::DONE_ORDER_STATUSES)->count(),
                'sales' => (int) (clone $paid)->sum('amount'),
                'paid_orders' => (clone $paid)->count(),
                'shops' => $isShop
                    ? DB::table('shops')->where('id', $shopId)->whereNull('deleted_at')->count()
                    : DB::table('shops')->whereNull('deleted_at')->count(),
                'pending_shops' => $isShop ? 0 : DB::table('shops')->whereNull('deleted_at')->where('status', 'pending')->count(),
                'open_requests' => DB::table('part_requests')->whereNull('deleted_at')->where('status', 'open')->count(),
                'recent_orders' => $this->orderQuery($shopId)
                    ->whereIn('o.status', self::ACTIVE_ORDER_STATUSES)->limit(5)->get(),
                // Топ 10 дэлгүүр — төлбөр орсон захиалгын нийлбэрээр
                'top_shops' => $this->salesByShop($shopId, 10),
                // Төлбөр орсон дэлгүүрүүд — төлбөр нь баталгаажсан захиалгатай дэлгүүрүүд
                'paid_shops' => $this->salesByShop($shopId, 50, true),
                // Сүүлийн 6 сарын борлуулалт — одоогийн сарыг өмнөх сартай харьцуулах графикт
                'monthly' => $this->monthlySales($shopId, 6),
            ],
        ]);
    }

    /// GET /admin/api/users   бүртгэлтэй хэрэглэгчдийн жагсаалт (зөвхөн харах)
    /// ?role= — үүргээр шүүнэ (1=хэрэглэгч, 3=дэлгүүр, 4=админ, 5=засвар). Хоосон бол бүгд.
    function users()
    {
        $rows = DB::table('users as u')
            ->whereNull('u.deleted_at')
            ->where('u.role', '!=', 4)
            ->select(...array_merge(
                ['u.id', 'u.login', 'u.first_name', 'u.last_name', 'u.email', 'u.phone', 'u.role', 'u.status', 'u.created_at'],
                // Баталгаажуулалтын код: багана migration ажиллаагүй бол select алдаана, тиймээс нөхцөлтэй нэмнэ
                Schema::hasColumn('users', 'verified_code') ? ['u.verified_code'] : [],
                [
                DB::raw('(select count(*) from orders o where o.user_id = u.id and o.deleted_at is null) as orders_count'),
                DB::raw('(select count(*) from part_requests r where r.user_id = u.id and r.deleted_at is null) as requests_count'),
                DB::raw('(select s.name from shops s where s.user_id = u.id and s.deleted_at is null limit 1) as shop_name'),
                ]))
            ->orderByDesc('u.id');
        if (request('role') !== null && request('role') !== '') {
            $rows->where('u.role', (int) request('role'));
        }
        if (request('q')) {
            $q = '%' . request('q') . '%';
            $rows->where(function ($w) use ($q) {
                $w->where('u.login', 'like', $q)->orWhere('u.first_name', 'like', $q)
                    ->orWhere('u.email', 'like', $q)->orWhere('u.phone', 'like', $q);
            });
        }
        return response()->json(['status' => true, 'data' => $rows->get()]);
    }

    /// GET /admin/api/orders?group=placed|delivered|closed   (шинэ нь эхэндээ)
    /// placed = захиалга өгөгдсөн (идэвхтэй), delivered = хүргэгдсэн, closed = цуцлагдсан
    function orders()
    {
        $groups = [
            'placed' => self::ACTIVE_ORDER_STATUSES,
            'delivered' => self::DONE_ORDER_STATUSES,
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
            ->select('o.id', DB::raw("concat('#', lpad(o.id, 5, '0')) as no"), 'o.amount', 'o.status', 'o.payment_status',
                'o.reference_code', 'o.receipt_url', 'o.paid_at', 'o.confirmed_at', 'o.completed_at', 'o.created_at',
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
    /// Дэлгүүр / засварын газар нэвтэрсэн бол зөвхөн өөрийн мөр буцна.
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
                . $order('and o.status in (' . $this->sqlList(self::ACTIVE_ORDER_STATUSES) . ')') . ' as orders_active, '
                . $order('and o.status in (' . $this->sqlList(self::DONE_ORDER_STATUSES) . ')') . ' as orders_delivered, '
                . $order("and o.status = 'cancelled'") . ' as orders_cancelled, '
                . $sales . ' as sales, '
                . $offer('') . ' as offers_sent, '
                . $offer("and f.status = 'accepted'") . ' as offers_accepted, '
                . '(select count(*) from shop_products p where p.shop_id = s.id and p.deleted_at is null) as products_count',
                // placeholder-ууд дарааллаараа: total, active, delivered, cancelled, sales, offers_sent, offers_accepted
                array_merge($oBind, $oBind, $oBind, $oBind, $oBind, $fBind, $fBind)
            )
            ->orderByDesc('sales')->orderBy('s.name');

        $shopId = $this->ownShopId();
        if ($shopId !== null) {
            $rows->where('s.id', $shopId);
        }

        return response()->json(['status' => true, 'data' => $rows->get()]);
    }

    /// GET /admin/api/shops   дэлгүүрүүдийн мэдээлэл
    function shops()
    {
        $rows = DB::table('shops as s')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->whereNull('s.deleted_at')
            ->select('s.id', 's.name', 's.logo', 's.district', 's.address', 's.contact_name', 's.contact_phone',
                's.rating', 's.rating_count', 's.status', 's.created_at', 'u.login as owner_login',
                's.bank_name', 's.bank_account', 's.bank_account_name',
                DB::raw("(select count(*) from shop_bank_requests b where b.shop_id = s.id and b.status = 'pending') as pending_bank_requests"),
                DB::raw('(select count(*) from shop_products p where p.shop_id = s.id and p.deleted_at is null) as products_count'),
                DB::raw("(select count(*) from orders o where o.shop_id = s.id and o.deleted_at is null and o.status in (" . $this->sqlList(self::ACTIVE_ORDER_STATUSES) . ")) as active_orders"))
            ->orderByDesc('s.id');
        if (request('status')) {
            $rows->where('s.status', request('status'));
        }
        return response()->json(['status' => true, 'data' => $rows->get()]);
    }

    /// Сүүлийн $months сарын борлуулалт ба захиалгын тоо (одоогийн сарыг оролцуулна).
    /// `sales` = төлбөр орсон (paid), цуцлагдаагүй захиалгын нийлбэр — dashboard-ийн `sales`-тай ижил.
    /// Мөр байхгүй сарыг 0-ээр бөглөж, цагийн дарааллаар буцаана.
    private function monthlySales(?int $shopId, int $months = 6)
    {
        $first = now()->startOfMonth()->subMonths($months - 1);

        $rows = DB::table('orders as o')
            ->whereNull('o.deleted_at')
            ->where('o.created_at', '>=', $first)
            ->when($shopId !== null, fn ($q) => $q->where('o.shop_id', $shopId))
            ->selectRaw("date_format(o.created_at, '%Y-%m') as `month`,
                count(case when o.status != 'cancelled' then 1 end) as orders,
                coalesce(sum(case when o.payment_status = 'paid' and o.status != 'cancelled' then o.amount else 0 end), 0) as sales")
            ->groupBy('month')
            ->get()->keyBy('month');

        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $m = now()->startOfMonth()->subMonths($months - 1 - $i);
            $key = $m->format('Y-m');
            $row = $rows->get($key);
            $out[] = [
                'month' => $key,
                'label' => $m->format('Y.m'),
                'orders' => $row ? (int) $row->orders : 0,
                'sales' => $row ? (int) $row->sales : 0,
            ];
        }
        return $out;
    }

    /// Тогтмол төлвийн жагсаалтыг SQL `in (...)`-д: 'a','b'
    private function sqlList(array $values): string
    {
        return implode(',', array_map(fn ($v) => "'" . $v . "'", $values));
    }

    /// Дэлгүүр / засварын газар (role 3 | 5) нэвтэрсэн бол өөрийн дэлгүүрийн id.
    /// Админ бол null. Дэлгүүр бүртгэлгүй бол 0 (ямар ч мөр буцаахгүй).
    private function ownShopId(): ?int
    {
        $user = auth()->user();
        if (!$user || !in_array((int) $user->role, AdminOnly::SHOP_ROLES, true)) {
            return null;
        }
        $id = DB::table('shops')->where('user_id', $user->id)->whereNull('deleted_at')->value('id');
        return $id === null ? 0 : (int) $id;
    }

    /// Дэлгүүрийн борлуулалтын жагсаалт: төлбөр орсон (paid), цуцлагдаагүй захиалгаар.
    /// $shopId null бол бүх дэлгүүр; $onlyPaid бол зөвхөн төлбөр орсон дэлгүүрүүд.
    private function salesByShop(?int $shopId, int $limit, bool $onlyPaid = false)
    {
        $rows = DB::table('shops as s')
            ->whereNull('s.deleted_at')
            ->select('s.id', 's.name', 's.status',
                DB::raw("(select count(*) from orders o where o.shop_id = s.id and o.deleted_at is null and o.status != 'cancelled') as orders_count"),
                DB::raw("(select count(*) from orders o where o.shop_id = s.id and o.deleted_at is null and o.payment_status = 'paid' and o.status != 'cancelled') as paid_orders"),
                DB::raw("(select coalesce(sum(o.amount), 0) from orders o where o.shop_id = s.id and o.deleted_at is null and o.payment_status = 'paid' and o.status != 'cancelled') as sales"),
                DB::raw("(select max(o.created_at) from orders o where o.shop_id = s.id and o.deleted_at is null and o.payment_status = 'paid') as last_paid_at"))
            ->orderByDesc('sales')->orderBy('s.name');
        if ($shopId !== null) {
            $rows->where('s.id', $shopId);
        }
        $rows = $rows->get();
        if ($onlyPaid) {
            $rows = $rows->filter(fn ($r) => (int) $r->paid_orders > 0)->values();
        }
        return $rows->take($limit)->values();
    }

    private function orderQuery(?int $shopId = null)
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
            ->when($shopId !== null, fn ($q) => $q->where('o.shop_id', $shopId))
            ->orderByDesc('o.id');
    }
}
