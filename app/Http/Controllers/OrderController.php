<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/// Хэрэглэгчийн захиалга (`orders`): /api/order/*
/// status: pending | paid | shipped | delivered | cancelled
/// payment_status: unpaid | paid | refunded
class OrderController extends Controller
{
    /// POST /api/order/create   offer_id, [delivery(0|1), method]
    /// Төлбөрийн систем (QPay, StorePay, Pocket) холбогдтол "Төлөх" дарахад захиалга шууд
    /// `paid` төлөвтэй үүснэ. Сонгосон санал `accepted`, бусад нь `rejected`, хүсэлт `accepted` болно.
    function create()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
        }

        $offer = DB::table('offers as f')
            ->join('part_requests as r', 'r.id', '=', 'f.request_id')
            ->join('shops as s', 's.id', '=', 'f.shop_id')
            ->where('f.id', request('offer_id'))->where('r.user_id', $user->id)
            ->whereNull('f.deleted_at')->whereNull('r.deleted_at')
            ->select('f.id', 'f.price', 'f.shop_id', 'f.request_id', 'f.status', 'r.status as request_status',
                'r.title', 's.user_id as shop_user_id')
            ->first();
        if (!$offer) {
            return response()->json(['status' => false, 'msg' => 'Санал олдсонгүй']);
        }
        if ($offer->status !== 'sent' || $offer->request_status !== 'open') {
            return response()->json(['status' => false, 'msg' => 'Энэ хүсэлтэд захиалга өгөгдсөн байна']);
        }

        $addressId = null;
        if ((int) request('delivery') === 1) {
            $addressId = DB::table('addresses')->where('user_id', $user->id)->where('is_default', 1)
                ->whereNull('deleted_at')->value('id');
        }

        $orderId = DB::transaction(function () use ($user, $offer, $addressId) {
            $id = DB::table('orders')->insertGetId([
                'user_id' => $user->id,
                'shop_id' => $offer->shop_id,
                'offer_id' => $offer->id,
                'address_id' => $addressId,
                'amount' => $offer->price,
                'status' => 'paid',
                'payment_status' => 'paid',
            ]);
            DB::table('offers')->where('id', $offer->id)->update(['status' => 'accepted']);
            DB::table('offers')->where('request_id', $offer->request_id)->where('id', '!=', $offer->id)
                ->whereNull('deleted_at')->update(['status' => 'rejected']);
            DB::table('part_requests')->where('id', $offer->request_id)->update(['status' => 'accepted']);
            DB::table('notifications')->insert([
                'user_id' => $offer->shop_user_id,
                'type' => 'order',
                'title' => 'Шинэ захиалга ирлээ',
                'body' => '"' . $offer->title . '" хүсэлтийн саналыг хэрэглэгч сонгож, төлбөрөө төлсөн байна.',
                'ref_type' => 'order',
                'ref_id' => $id,
            ]);
            return $id;
        });

        return response()->json([
            'status' => true,
            'msg' => 'Төлбөр амжилттай төлөгдлөө',
            'data' => ['id' => $orderId, 'no' => '#' . str_pad($orderId, 5, '0', STR_PAD_LEFT)],
        ]);
    }

    /// GET /api/order/list   миний захиалгууд (шинэ нь эхэндээ)
    /// Хариу: {status, data:[{id,no,status,payment_status,amount,title,shop:{id,name,logo},address,created_at}]}
    function list()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
        }

        $rows = DB::table('orders as o')
            ->leftJoin('shops as s', 's.id', '=', 'o.shop_id')
            ->leftJoin('offers as f', 'f.id', '=', 'o.offer_id')
            ->leftJoin('part_requests as r', 'r.id', '=', 'f.request_id')
            ->leftJoin('addresses as a', 'a.id', '=', 'o.address_id')
            ->where('o.user_id', $user->id)->whereNull('o.deleted_at')
            ->orderByDesc('o.id')->limit(100)
            ->select(
                'o.id', 'o.status', 'o.payment_status', 'o.amount', 'o.created_at',
                's.id as shop_id', 's.name as shop_name', 's.logo as shop_logo',
                'r.title as title', 'a.detail as address'
            )->get();

        $data = $rows->map(function ($o) {
            return [
                'id' => $o->id,
                'no' => '#' . str_pad($o->id, 5, '0', STR_PAD_LEFT),
                'status' => $o->status,
                'payment_status' => $o->payment_status,
                'amount' => (int) $o->amount,
                'title' => $o->title,
                'shop' => ['id' => $o->shop_id, 'name' => $o->shop_name, 'logo' => $o->shop_logo],
                'address' => $o->address,
                'created_at' => Carbon::parse($o->created_at)->toIso8601String(),
            ];
        })->values();

        return response()->json(['status' => true, 'data' => $data]);
    }
}
