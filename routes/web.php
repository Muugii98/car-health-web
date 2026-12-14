<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

/// Нууцлалын бодлого (type=3), үйлчилгээний нөхцөл (type=2) — `contents`
/// хүснэгтээс уншина. Олдвол түүний `title`/`body`-г, олдохгүй бол сүүлчийн
/// fallback текстийг харуулна. Ингэснээр админ Контентоос засах боломжтой.
Route::get('/privacy', 'App\Http\Controllers\PageController@legal')->defaults('type', 3)->name('privacy');
Route::get('/terms', 'App\Http\Controllers\PageController@legal')->defaults('type', 2)->name('terms');

/// Бүртгэл устгах хуудас — Google Play-ийн шаардсан нийтийн линк.
Route::get('/account-delete', function () {
    return view('account-delete');
})->name('account-delete');

/// Хуучин холбоос — /policy нь /privacy руу шилжинэ.
Route::redirect('/policy', '/privacy');

/// Локал орчинд DB нь production тул upload-уудын файл локал дээр байдаггүй.
/// Valet нь байгаа файлыг шууд өгдөг, олдохгүй /uploads/* -г production руу чиглүүлнэ.
if (app()->environment('local')) {
    Route::get('/uploads/{path}', function (string $path) {
        return redirect()->away('http://car-health.mn/uploads/' . $path);
    })->where('path', '.*');
}

/// admin — админ (role 4) болон дэлгүүр / засварын газар (role 3 | 5) нэвтэрнэ.
/// Дэлгүүр нь зөвхөн өөрийн хянах самбар, тайлангаа харна (AdminController нь
/// shop_id-аар шүүнэ). Бусад API зам зөвхөн админд `admin` middleware-ээр хаалттай.
Route::namespace('App\Http\Controllers')
    ->prefix('admin')
    ->middleware(['jwt'])
    ->group(function ($router) {
        $router->get('/', 'PageController@index')->middleware('admin:4,3,5,7');

        $router->prefix('api')->group(function ($router) {
            // Хянах самбар ба дэлгүүрийн тайлан: дэлгүүр өөрийн мэдээллийг харна
            $router->get('/dashboard', 'AdminController@dashboard')->middleware('admin:4,3,5,7');
            $router->get('/reports/shops', 'AdminController@shopReport')->middleware('admin:4,3,5,7');

            // Дараах нь зөвхөн админ
            $router->middleware('admin')->group(function ($router) {
                $router->get('/orders', 'AdminController@orders');
                $router->get('/orders/{id}', 'AdminController@orderDetail');
                $router->get('/requests', 'AdminController@requests');
                $router->get('/requests/{id}', 'AdminController@requestDetail');
                $router->get('/shops', 'AdminController@shops');
                $router->post('/shops', 'AdminShopController@create');
                $router->get('/shops/{id}', 'AdminShopController@detail');
                $router->post('/shops/{id}', 'AdminShopController@update');
                $router->get('/bank-requests', 'AdminShopController@bankRequests');
                $router->get('/users', 'AdminController@users');
                $router->post('/bank-requests/{id}/approve', 'AdminShopController@approveBank');
                $router->post('/bank-requests/{id}/reject', 'AdminShopController@rejectBank');
            });
        });
    });
