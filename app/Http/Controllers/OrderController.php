<?php

namespace App\Http\Controllers;

use App\Support\OrderFlow;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/// Хэрэглэгчийн захиалга (`orders`): /api/order/*
/// Шууд шилжүүлгийн урсгал (App\Support\OrderFlow):
///   pending → paid_by_user → confirmed_paid → (хүргэлттэй бол) shipped → completed
///   (+ disputed, cancelled)
/// Хуучин захиалгууд: paid → shipped → delivered.
/// payment_status: unpaid | paid | refunded
class OrderController extends Controller
{
    /// POST /api/order/create   offer_id, [delivery(0|1)]
    /// Хэрэглэгч саналыг "Баталгаажуулах" дарахад захиалга `pending` төлөвтэй, давтагдашгүй
    /// гүйлгээний утгатай (reference_code) үүснэ. Сонгосон санал `accepted`, бусад нь `rejected`,
    /// хүсэлт `accepted` болно. Хариунд дэлгүүрийн холбоо барих болон дансны мэдээлэл ирнэ.
    function create()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $offer = DB::table('offers as f')
            ->join('part_requests as r', 'r.id', '=', 'f.request_id')
            ->join('shops as s', 's.id', '=', 'f.shop_id')
            ->where('f.id', request('offer_id'))->where('r.user_id', $user->id)
            ->whereNull('f.deleted_at')->whereNull('r.deleted_at')
            ->select('f.id', 'f.price', 'f.shop_id', 'f.request_id', 'f.status', 'r.status as request_status',
                'r.title', 's.user_id as shop_user_id', 's.bank_name', 's.bank_account', 's.bank_account_name')
            ->first();
        if (!$offer) {
            return response()->json(['status' => false, 'msg' => 'Санал олдсонгүй']);
        }
        if ($offer->status !== 'sent' || $offer->request_status !== 'open') {
            return response()->json(['status' => false, 'msg' => 'Энэ хүсэлтэд захиалга өгөгдсөн байна']);
        }
        if (!OrderFlow::hasBank($offer)) {
            return response()->json(['status' => false, 'msg' => 'Дэлгүүрийн дансны мэдээлэл бүрэн биш байна. Өөр санал сонгоно уу']);
        }

        $addressId = null;
        if ((int) request('delivery') === 1) {
            // Checkout дээр сонгосон хаяг (өөрийн хаяг мөн эсэхийг шалгана).
            $requestedId = (int) request('address_id');
            if ($requestedId > 0) {
                $addressId = DB::table('addresses')->where('id', $requestedId)
                    ->where('user_id', $user->id)->whereNull('deleted_at')->value('id');
                if (!$addressId) {
                    return response()->json([
                        'status' => false,
                        'msg' => 'Сонгосон хүргэлтийн хаяг олдсонгүй',
                    ]);
                }
            } else {
                // Хуучин хувилбар: үндсэн хаяг, байхгүй бол эхний хаягийг сонгоно.
                $addressId = DB::table('addresses')->where('user_id', $user->id)
                    ->where('is_default', 1)->whereNull('deleted_at')->value('id');
                if (!$addressId) {
                    $addressId = DB::table('addresses')->where('user_id', $user->id)
                        ->whereNull('deleted_at')->orderBy('id')->value('id');
                }
            }
            if (!$addressId) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Хүргэлтийн хаяг бүртгэгдээгүй байна. Эхлээд хаягаа нэмнэ үү',
                ]);
            }
        }

        $orderId = DB::transaction(function () use ($user, $offer, $addressId) {
            $id = DB::table('orders')->insertGetId([
                'user_id' => $user->id,
                'shop_id' => $offer->shop_id,
                'offer_id' => $offer->id,
                'address_id' => $addressId,
                'amount' => $offer->price,
                'status' => OrderFlow::PENDING,
                'payment_status' => 'unpaid',
                'reference_code' => OrderFlow::referenceCode(),
            ]);
            OrderFlow::log($id, null, OrderFlow::PENDING, $user->id);
            DB::table('offers')->where('id', $offer->id)->update(['status' => 'accepted']);
            DB::table('offers')->where('request_id', $offer->request_id)->where('id', '!=', $offer->id)
                ->whereNull('deleted_at')->update(['status' => 'rejected']);
            DB::table('part_requests')->where('id', $offer->request_id)->update(['status' => 'accepted']);
            OrderFlow::notify($offer->shop_user_id, 'Таны саналыг сонголоо',
                '"' . $offer->title . '" хүсэлтийн саналыг хэрэглэгч сонголоо. Төлбөр таны данс руу шилжинэ.', $id);
            return $id;
        });

        return $this->detailResponse($user->id, $orderId, 'Захиалга баталгаажлаа');
    }

    /// GET /api/order/detail?id=ID   захиалгын дэлгэрэнгүй: дэлгүүрийн холбоо барих, дансны мэдээлэл,
    /// гүйлгээний утга, төлөв, огноонууд. Зөвхөн захиалгын эзэн харна.
    function detail()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        return $this->detailResponse($user->id, request('id'));
    }

    /// POST /api/order/paid   id, [receipt — /api/car-health/upload-оос ирсэн гүйлгээний зураг]
    /// pending → paid_by_user. Дэлгүүрт мэдэгдэл очно.
    function paid()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        $order = $this->own($user->id, request('id'));
        if (!$order) return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        if (!OrderFlow::can('user', $order->status, OrderFlow::PAID_BY_USER)) {
            return response()->json(['status' => false, 'msg' => 'Энэ төлөвт шилжүүлэх боломжгүй']);
        }

        $extra = [];
        if (request()->filled('receipt')) {
            $extra['receipt_url'] = $this->relativePath(request('receipt'));
        }
        $ok = DB::transaction(function () use ($user, $order, $extra) {
            if (!OrderFlow::change($order, OrderFlow::PAID_BY_USER, $user->id, $extra)) return false;
            OrderFlow::notify($order->shop_user_id, 'Төлбөр шилжүүлсэн',
                'Хэрэглэгч ' . OrderFlow::no($order->id) . ' захиалгын төлбөрийг ' . $order->reference_code
                . ' гүйлгээний утгаар шилжүүлсэн байна. Дансаа шалгаад "Хүлээн авлаа" дарна уу.', $order->id, 'payment');
            return true;
        });
        if (!$ok) return response()->json(['status' => false, 'msg' => 'Захиалгын төлөв өөрчлөгдсөн байна. Дахин оролдоно уу']);
        return $this->detailResponse($user->id, $order->id, 'Төлбөр хийснийг дэлгүүрт мэдэгдлээ');
    }

    /// POST /api/order/receipt   id, receipt — гүйлгээний зургийг нэмэх/солих.
    /// Зөвхөн төлбөр баталгаажаагүй үед (pending / paid_by_user / disputed).
    function receipt()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        $order = $this->own($user->id, request('id'));
        if (!$order) return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        if (!in_array($order->status, [OrderFlow::PENDING, OrderFlow::PAID_BY_USER, OrderFlow::DISPUTED], true)) {
            return response()->json(['status' => false, 'msg' => 'Төлбөр баталгаажсны дараа баримт солих боломжгүй']);
        }
        if (!request()->filled('receipt')) {
            return response()->json(['status' => false, 'msg' => 'Гүйлгээний зураг олдсонгүй']);
        }

        DB::table('orders')->where('id', $order->id)->update([
            'receipt_url' => $this->relativePath(request('receipt')),
        ]);
        if ($order->status !== OrderFlow::PENDING) {
            OrderFlow::notify($order->shop_user_id, 'Гүйлгээний зураг шинэчлэгдлээ',
                'Хэрэглэгч ' . OrderFlow::no($order->id) . ' захиалгын гүйлгээний зургийг '
                . 'шинэчиллээ. Дансаа шалгаад "Хүлээн авлаа" дарна уу.', $order->id, 'payment');
        }
        return $this->detailResponse($user->id, $order->id, 'Гүйлгээний зураг хадгалагдлаа');
    }

    /// POST /api/order/complete   id   — хэрэглэгч бараагаа авснаа баталгаажуулна.
    /// confirmed_paid (очиж авах) эсвэл shipped (хүргэлттэй) → completed.
    function complete()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        $order = $this->own($user->id, request('id'));
        if (!$order) return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        if (!OrderFlow::can('user', $order->status, OrderFlow::COMPLETED)) {
            return response()->json(['status' => false, 'msg' => 'Энэ төлөвт шилжүүлэх боломжгүй']);
        }

        $ok = DB::transaction(function () use ($user, $order) {
            if (!OrderFlow::change($order, OrderFlow::COMPLETED, $user->id)) return false;
            OrderFlow::notify($order->shop_user_id, 'Захиалга дууслаа',
                'Хэрэглэгч ' . OrderFlow::no($order->id) . ' захиалгын бараагаа хүлээн авснаа баталгаажууллаа.', $order->id);
            return true;
        });
        if (!$ok) return response()->json(['status' => false, 'msg' => 'Захиалгын төлөв өөрчлөгдсөн байна. Дахин оролдоно уу']);
        return $this->detailResponse($user->id, $order->id, 'Захиалга дууслаа');
    }

    /// Үнэлгээ өгч болох төлвүүд: бараагаа хүлээн авсан (шинэ урсгал) эсвэл хүргэгдсэн (хуучин).
    const REVIEWABLE = [OrderFlow::COMPLETED, 'delivered'];

    /// POST /api/order/review   id, rating (1–5), [comment ≤500]
    /// Бараагаа хүлээн авсны дараа нэг захиалгад нэг удаа. Дэлгүүрийн rating / rating_count-ийг
    /// бүх үнэлгээний дунджаар дахин тооцоолж, дэлгүүрт мэдэгдэнэ.
    function review()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        $validator = Validator::make(request()->all(), [
            'id' => 'required|integer',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'error' => $validator->errors(), 'msg' => 'Үнэлгээгээ сонгоно уу']);
        }
        $order = $this->own($user->id, request('id'));
        if (!$order) return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        if (!in_array($order->status, self::REVIEWABLE, true)) {
            return response()->json(['status' => false, 'msg' => 'Бараагаа хүлээн авсны дараа үнэлгээ өгнө']);
        }

        $rating = (int) request('rating');
        $comment = trim((string) request('comment')) ?: null;
        $error = DB::transaction(function () use ($user, $order, $rating, $comment) {
            // Дэлгүүрийн мөрийг түгжиж, зэрэг ирсэн үнэлгээнүүдийн дунджийг зөв тооцно
            DB::table('shops')->where('id', $order->shop_id)->lockForUpdate()->first();
            if (DB::table('order_reviews')->where('order_id', $order->id)->exists()) {
                return 'Та энэ захиалгад үнэлгээ өгсөн байна';
            }
            DB::table('order_reviews')->insert([
                'order_id' => $order->id,
                'shop_id' => $order->shop_id,
                'user_id' => $user->id,
                'rating' => $rating,
                'comment' => $comment,
            ]);
            $agg = DB::table('order_reviews')->where('shop_id', $order->shop_id)
                ->selectRaw('avg(rating) as avg, count(*) as cnt')->first();
            DB::table('shops')->where('id', $order->shop_id)->update([
                'rating' => round((float) $agg->avg, 1),
                'rating_count' => (int) $agg->cnt,
            ]);
            OrderFlow::notify($order->shop_user_id, 'Шинэ үнэлгээ: ' . str_repeat('★', $rating),
                OrderFlow::no($order->id) . ' захиалга' . ($comment ? ': "' . mb_strimwidth($comment, 0, 120, '…') . '"' : ''),
                $order->id);
            return null;
        });
        if ($error) return response()->json(['status' => false, 'msg' => $error]);
        return $this->detailResponse($user->id, $order->id, 'Үнэлгээ өгсөнд баярлалаа');
    }

    /// Захиалгын үнэлгээ ({rating, comment, created_at} | null). Хүснэгт үүсээгүй бол null.
    private function reviewOf($orderId)
    {
        if (!Schema::hasTable('order_reviews')) return null;
        $r = DB::table('order_reviews')->where('order_id', $orderId)
            ->select('rating', 'comment', 'created_at')->first();
        return $r ? [
            'rating' => (int) $r->rating,
            'comment' => $r->comment,
            'created_at' => Carbon::parse($r->created_at)->toIso8601String(),
        ] : null;
    }

    /// GET /api/order/list   миний захиалгууд (шинэ нь эхэндээ)
    /// Хариу: {status, data:[{id,no,status,payment_status,reference_code,amount,title,
    ///         shop:{id,name,logo,phone},address,created_at}]}
    function list()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $rows = DB::table('orders as o')
            ->leftJoin('shops as s', 's.id', '=', 'o.shop_id')
            ->leftJoin('users as su', 'su.id', '=', 's.user_id')
            ->leftJoin('offers as f', 'f.id', '=', 'o.offer_id')
            ->leftJoin('part_requests as r', 'r.id', '=', 'f.request_id')
            ->leftJoin('addresses as a', 'a.id', '=', 'o.address_id')
            ->where('o.user_id', $user->id)->whereNull('o.deleted_at')
            ->orderByDesc('o.id')->limit(100)
            ->select(
                'o.id', 'o.offer_id', 'o.status', 'o.payment_status', 'o.reference_code', 'o.amount', 'o.created_at',
                's.id as shop_id', 's.name as shop_name', 's.logo as shop_logo',
                's.contact_phone as shop_contact_phone', 'su.phone as shop_phone',
                'r.title as title', 'a.detail as address'
            )->get();
        // Үнэлгээ (хүснэгт үүсээгүй бол алгасна)
        $reviews = Schema::hasTable('order_reviews') && $rows->isNotEmpty()
            ? DB::table('order_reviews')->whereIn('order_id', $rows->pluck('id'))->pluck('rating', 'order_id')
            : collect();

        $data = $rows->map(function ($o) use ($reviews) {
            return [
                'id' => $o->id,
                'no' => OrderFlow::no($o->id),
                // Дэлгүүрийг мэдээлэх/блоклоход ашиглана (report target_type=offer).
                'offer_id' => (int) $o->offer_id,
                'status' => $o->status,
                'payment_status' => $o->payment_status,
                'reference_code' => $o->reference_code,
                'amount' => (int) $o->amount,
                'title' => $o->title,
                'shop' => [
                    'id' => $o->shop_id,
                    'name' => $o->shop_name,
                    'logo' => $o->shop_logo,
                    'phone' => !empty($o->shop_contact_phone) ? $o->shop_contact_phone : $o->shop_phone,
                ],
                'address' => $o->address,
                'created_at' => Carbon::parse($o->created_at)->toIso8601String(),
                'review_rating' => isset($reviews[$o->id]) ? (int) $reviews[$o->id] : null,
            ];
        })->values();

        return response()->json(['status' => true, 'data' => $data]);
    }

    /// Хэрэглэгчийн өөрийн захиалга + дэлгүүрийн эзний id.
    private function own($userId, $id)
    {
        return DB::table('orders as o')
            ->join('shops as s', 's.id', '=', 'o.shop_id')
            ->where('o.id', $id)->where('o.user_id', $userId)->whereNull('o.deleted_at')
            ->select('o.id', 'o.status', 'o.reference_code', 'o.shop_id', 's.user_id as shop_user_id')
            ->first();
    }

    /// Хариу: {status, msg, data:{id,no,status,payment_status,amount,title,reference_code,receipt_url,
    ///         paid_at,confirmed_at,completed_at,created_at,address,
    ///         shop:{id,name,logo,phone,address,lat,lng},
    ///         bank:{name,account,account_name}}}
    private function detailResponse($userId, $id, $msg = null)
    {
        $o = DB::table('orders as o')
            ->join('shops as s', 's.id', '=', 'o.shop_id')
            ->leftJoin('users as su', 'su.id', '=', 's.user_id')
            ->leftJoin('offers as f', 'f.id', '=', 'o.offer_id')
            ->leftJoin('part_requests as r', 'r.id', '=', 'f.request_id')
            ->leftJoin('addresses as a', 'a.id', '=', 'o.address_id')
            ->where('o.id', $id)->where('o.user_id', $userId)->whereNull('o.deleted_at')
            ->select(
                'o.id', 'o.status', 'o.payment_status', 'o.amount', 'o.reference_code', 'o.receipt_url',
                'o.paid_at', 'o.confirmed_at', 'o.completed_at', 'o.created_at',
                's.id as shop_id', 's.name as shop_name', 's.logo as shop_logo', 's.address as shop_address',
                's.lat', 's.lng', 's.contact_phone as shop_contact_phone', 'su.phone as shop_phone',
                's.rating as shop_rating', 's.rating_count as shop_rating_count',
                // Борлуулалтын тоо: дууссан захиалга (санал дээрхтэй ижил)
                DB::raw("(select count(*) from orders so where so.shop_id = s.id and so.deleted_at is null
                    and so.status in ('completed','delivered')) as shop_sales_count"),
                's.bank_name', 's.bank_account', 's.bank_account_name',
                'r.title', 'a.detail as address'
            )->first();
        if (!$o) {
            return response()->json(['status' => false, 'msg' => 'Захиалга олдсонгүй']);
        }
        $date = fn ($v) => $v ? Carbon::parse($v)->toIso8601String() : null;

        return response()->json(['status' => true, 'msg' => $msg, 'data' => [
            'id' => $o->id,
            'no' => OrderFlow::no($o->id),
            'status' => $o->status,
            'payment_status' => $o->payment_status,
            'amount' => (int) $o->amount,
            'title' => $o->title,
            'reference_code' => $o->reference_code,
            'receipt_url' => $o->receipt_url,
            'paid_at' => $date($o->paid_at),
            'confirmed_at' => $date($o->confirmed_at),
            'completed_at' => $date($o->completed_at),
            'created_at' => $date($o->created_at),
            'address' => $o->address,
            'shop' => [
                'id' => $o->shop_id,
                'name' => $o->shop_name,
                'logo' => $o->shop_logo,
                'phone' => !empty($o->shop_contact_phone) ? $o->shop_contact_phone : $o->shop_phone,
                'address' => $o->shop_address,
                'lat' => $o->lat === null ? null : (float) $o->lat,
                'lng' => $o->lng === null ? null : (float) $o->lng,
                'rating' => round((float) $o->shop_rating, 1),
                'rating_count' => (int) $o->shop_rating_count,
                'sales_count' => (int) $o->shop_sales_count,
            ],
            'review' => $this->reviewOf($o->id),
            'bank' => [
                'name' => $o->bank_name,
                'account' => $o->bank_account,
                'account_name' => $o->bank_account_name,
            ],
        ]]);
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
