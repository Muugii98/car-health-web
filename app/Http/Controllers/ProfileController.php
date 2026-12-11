<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/// Мобайл аппын хэрэглэгч / дэлгүүрийн профайл: /api/profile/*
class ProfileController extends Controller
{
    /// POST /api/profile/update  (Authorization: Bearer <token>)
    /// Хэрэглэгч: name, [avatar]. Дэлгүүр: name(холбоо барих), shop_name, shop_address,
    /// [shop_description], [shop_phone — холбоо барих 8 оронтой утас], [shop_lat, shop_lng — газрын зургаас сонгосон байршил], [logo]. avatar/logo нь /api/car-health/upload-оос ирсэн URL.
    /// Дансыг (bank_*) эндээс засахгүй — илгээсэн ч үл тооно. Данс солих бол /api/shop/bank-request (админ батална).
    /// Илгээгээгүй (key байхгүй) зураг өөрчлөгдөхгүй; хоосон string бол устгана.
    function update()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
        }
        $isShop = in_array((int) $user->role, AuthApiController::BUSINESS_ROLES, true);
        $rules = ['name' => 'required|max:100'];
        if ($isShop) {
            $rules['shop_name'] = 'required|max:150';
            $rules['shop_address'] = 'required|max:255';
            $rules['shop_phone'] = ['nullable', 'regex:/^\d{8}$/'];
            $rules['shop_lat'] = 'nullable|numeric|between:-90,90';
            $rules['shop_lng'] = 'nullable|numeric|between:-180,180';
        }
        $validator = Validator::make(request()->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Талбарыг зөв бөглөнө үү!',
            ]);
        }

        DB::transaction(function () use ($user, $isShop) {
            $userData = ['first_name' => trim(request('name'))];
            if (request()->has('avatar')) {
                $userData['avatar'] = $this->relativePath(request('avatar'));
            }
            DB::table('users')->where('id', $user->id)->update($userData);

            if ($isShop) {
                $shopData = [
                    'name' => trim(request('shop_name')),
                    'address' => trim(request('shop_address')),
                    'contact_name' => trim(request('name')),
                    'description' => trim((string) request('shop_description')) ?: null,
                ];
                if (request()->filled('shop_lat') && request()->filled('shop_lng') && Schema::hasColumn('shops', 'lat')) {
                    $shopData['lat'] = request('shop_lat');
                    $shopData['lng'] = request('shop_lng');
                }
                if (request()->has('shop_phone') && Schema::hasColumn('shops', 'contact_phone')) {
                    $shopData['contact_phone'] = trim((string) request('shop_phone')) ?: null;
                }
                if (request()->has('logo')) {
                    $shopData['logo'] = $this->relativePath(request('logo'));
                }
                DB::table('shops')->where('user_id', $user->id)->whereNull('deleted_at')->update($shopData);
            }
        });

        return response()->json([
            'status' => true,
            'msg' => 'Амжилттай хадгаллаа',
            'data' => AuthApiController::payload($user->id),
        ]);
    }

    /// Upload-оос ирсэн бүтэн URL-ээс домэйныг хасаж "/uploads/xxx.jpg" хэлбэрээр хадгална.
    /// Хоосон бол null (зураг устгана). Апп `baseUrl + path`-аар харуулна.
    private function relativePath($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        return '/' . ltrim($path, '/');
    }
}
