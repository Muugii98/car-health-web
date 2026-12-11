<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/// Утасны push токен: /api/device/*
/// Апп нэвтэрсний дараа Firebase-ийн токеноо энд илгээнэ. Сервер тухайн
/// хэрэглэгчийн бүх токен руу мэдэгдэл илгээнэ (App\Support\Push).
class DeviceController extends Controller
{
    /// POST /api/device/token   token, platform=android|ios
    /// Нэг токен зөвхөн нэг хэрэглэгчид хамаарна: өмнөх бичлэгийг шинэчилнэ
    /// (нэг утсаар өөр хэрэглэгч нэвтэрсэн үед).
    function register()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $token = trim((string) request('token'));
        if ($token === '') {
            return response()->json(['status' => false, 'msg' => 'Токен хоосон байна']);
        }

        DB::table('device_tokens')->updateOrInsert(
            ['token' => $token],
            [
                'user_id' => $user->id,
                'platform' => request('platform') === 'ios' ? 'ios' : 'android',
                'deleted_at' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
        return response()->json(['status' => true, 'msg' => 'Токен хадгалагдлаа']);
    }

    /// POST /api/device/token/delete   token
    /// Гарах үед дуудна: энэ утас руу мэдэгдэл явуулахгүй.
    function remove()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $token = trim((string) request('token'));
        if ($token !== '') {
            DB::table('device_tokens')->where('token', $token)->where('user_id', $user->id)
                ->update(['deleted_at' => now(), 'updated_at' => now()]);
        }
        return response()->json(['status' => true, 'msg' => 'Токен хаагдлаа']);
    }

    private function unauthorized()
    {
        return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
    }
}
