<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/// Дэлгүүрийн борлуулдаг бараа (`shop_products`): /api/shop/products, /api/shop/product/*
/// images нь JSON массив ("/uploads/x.jpg" хэлбэрийн замууд). Зөвхөн дэлгүүрийн эрхтэй (role 3) хэрэглэгч.
class ShopProductController extends Controller
{
    /// GET /api/shop/products
    function list()
    {
        [$shop, $error] = $this->shop();
        if ($error) return $error;
        return $this->respond($shop->id);
    }

    /// POST /api/shop/product/save   name, price, stock, [car_label, condition(new|used), warranty, images[]]
    function save()
    {
        [$shop, $error] = $this->shop();
        if ($error) return $error;

        $validator = Validator::make(request()->all(), [
            'name' => 'required|max:160',
            'price' => 'required|integer|min:1',
            'stock' => 'nullable|integer|min:0',
            'car_label' => 'nullable|max:160',
            'condition' => 'nullable|in:new,used',
            'warranty' => 'nullable|max:80',
            'images' => 'nullable|array|max:5',
            'images.*' => 'string|max:255',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Нэр болон үнээ зөв оруулна уу',
            ]);
        }

        $images = array_map(function ($url) {
            $path = parse_url(trim($url), PHP_URL_PATH) ?: $url;
            return '/' . ltrim($path, '/');
        }, (array) request('images', []));

        DB::table('shop_products')->insert([
            'shop_id' => $shop->id,
            'name' => trim(request('name')),
            'car_label' => trim((string) request('car_label')) ?: null,
            'condition' => request('condition') ?: 'new',
            'price' => request('price'),
            'stock' => (int) request('stock', 0),
            'warranty' => trim((string) request('warranty')) ?: null,
            'images' => $images ? json_encode($images, JSON_UNESCAPED_UNICODE) : null,
        ]);
        return $this->respond($shop->id, 'Бараа нэмэгдлээ');
    }

    /// POST /api/shop/product/delete   id
    function delete()
    {
        [$shop, $error] = $this->shop();
        if ($error) return $error;

        $found = DB::table('shop_products')->where('id', request('id'))->where('shop_id', $shop->id)
            ->whereNull('deleted_at')->update(['deleted_at' => now()]);
        if (!$found) {
            return response()->json(['status' => false, 'msg' => 'Бараа олдсонгүй']);
        }
        return $this->respond($shop->id, 'Бараа устгагдлаа');
    }

    private function respond($shopId, $msg = null)
    {
        $data = DB::table('shop_products')->where('shop_id', $shopId)->whereNull('deleted_at')
            ->orderByDesc('id')->limit(200)
            ->select('id', 'name', 'car_label', 'condition', 'price', 'stock', 'warranty', 'images')->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'car' => $p->car_label,
                    'condition' => $p->condition,
                    'price' => (int) $p->price,
                    'stock' => (int) $p->stock,
                    'warranty' => $p->warranty,
                    'images' => $p->images ? (json_decode($p->images, true) ?: []) : [],
                ];
            })->values();
        return response()->json(['status' => true, 'msg' => $msg, 'data' => $data]);
    }

    /// [shop, error response]
    private function shop()
    {
        $user = auth()->user();
        if (!$user) {
            return [null, response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401)];
        }
        if (!in_array((int) $user->role, AuthApiController::BUSINESS_ROLES, true)) {
            return [null, response()->json(['status' => false, 'msg' => 'Дэлгүүрийн эрх шаардлагатай'])];
        }
        $shop = DB::table('shops')->where('user_id', $user->id)->whereNull('deleted_at')->first();
        if (!$shop) {
            return [null, response()->json(['status' => false, 'msg' => 'Дэлгүүрийн мэдээлэл олдсонгүй'])];
        }
        return [$shop, null];
    }
}
