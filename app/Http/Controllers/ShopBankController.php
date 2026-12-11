<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/// Дэлгүүрийн данс солих хүсэлт (апп): /api/shop/bank-request*
/// Дэлгүүр дансаа шууд засаж чадахгүй (аюулгүй байдал): хүсэлт илгээж, админ батлахад л данс солигдоно.
/// Нэг дэлгүүрт нэг л хүлээгдэж буй (pending) хүсэлт байна. Батлагдах хүртэл хэрэглэгчдэд хуучин данс харагдана.
class ShopBankController extends Controller
{
    /// GET /api/shop/bank-request   сүүлийн хүсэлт (байхгүй бол data = null)
    function show()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;
        return response()->json(['status' => true, 'data' => $this->latest($shop->id)]);
    }

    /// POST /api/shop/bank-request   bank_name, bank_account, bank_account_name, [note]
    function create()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $validator = Validator::make(request()->all(), array_merge(AdminShopController::bankRules(), [
            'note' => 'nullable|max:255',
        ]));
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Талбарыг зөв бөглөнө үү!',
            ]);
        }

        $new = [];
        foreach (AdminShopController::BANK_FIELDS as $key) {
            $new[$key] = trim((string) request($key));
        }
        $same = true;
        foreach (AdminShopController::BANK_FIELDS as $key) {
            if ((string) $shop->$key !== $new[$key]) $same = false;
        }
        if ($same) {
            return response()->json(['status' => false, 'msg' => 'Одоогийн данстай ижил байна']);
        }

        $error = DB::transaction(function () use ($user, $shop, $new) {
            // Зэрэг илгээхэд давхар хүсэлт үүсэхээс сэргийлж дэлгүүрийн мөрийг түгжинэ
            DB::table('shops')->where('id', $shop->id)->lockForUpdate()->first();
            if (DB::table('shop_bank_requests')->where('shop_id', $shop->id)->where('status', 'pending')->exists()) {
                return 'Таны өмнөх хүсэлт хянагдаж байна. Цуцлаад дахин илгээнэ үү.';
            }
            DB::table('shop_bank_requests')->insert(array_merge($new, [
                'shop_id' => $shop->id,
                'old_bank_name' => $shop->bank_name,
                'old_bank_account' => $shop->bank_account,
                'old_bank_account_name' => $shop->bank_account_name,
                'note' => trim((string) request('note')) ?: null,
                'status' => 'pending',
                'requested_by' => $user->id,
            ]));
            return null;
        });
        if ($error) {
            return response()->json(['status' => false, 'msg' => $error]);
        }

        return response()->json([
            'status' => true,
            'msg' => 'Хүсэлт илгээгдлээ. Админ баталсны дараа данс солигдоно.',
            'data' => $this->latest($shop->id),
        ]);
    }

    /// POST /api/shop/bank-request/cancel   хүлээгдэж буй хүсэлтээ цуцлах
    function cancel()
    {
        [$user, $shop, $error] = $this->shop();
        if ($error) return $error;

        $count = DB::table('shop_bank_requests')->where('shop_id', $shop->id)->where('status', 'pending')
            ->update(['status' => 'cancelled', 'updated_at' => now()]);
        if (!$count) {
            return response()->json(['status' => false, 'msg' => 'Хүлээгдэж буй хүсэлт алга']);
        }
        return response()->json(['status' => true, 'msg' => 'Хүсэлт цуцлагдлаа', 'data' => $this->latest($shop->id)]);
    }

    private function latest($shopId)
    {
        return DB::table('shop_bank_requests')->where('shop_id', $shopId)->orderByDesc('id')
            ->select('id', 'bank_name', 'bank_account', 'bank_account_name', 'note', 'status', 'admin_note',
                'reviewed_at', 'created_at')
            ->first();
    }

    /// [user, shop, error response]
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
