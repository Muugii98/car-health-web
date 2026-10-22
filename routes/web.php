<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

/// Локал орчинд DB нь production тул upload-уудын файл локал дээр байдаггүй.
/// Valet нь байгаа файлыг шууд өгдөг, олдохгүй /uploads/* -г production руу чиглүүлнэ.
if (app()->environment('local')) {
    Route::get('/uploads/{path}', function (string $path) {
        return redirect()->away('http://car-health.mn/uploads/' . $path);
    })->where('path', '.*');
}

/// admin
Route::namespace('App\Http\Controllers')
    ->prefix('admin')
    ->middleware(['jwt'])
    ->group(function ($router) {
        $router->get('/', 'PageController@index');

        $router->prefix('api')->group(function ($router) {
            $router->get('/dashboard', 'AdminController@dashboard');
            $router->get('/orders', 'AdminController@orders');
            $router->get('/orders/{id}', 'AdminController@orderDetail');
            $router->get('/requests', 'AdminController@requests');
            $router->get('/requests/{id}', 'AdminController@requestDetail');
            $router->get('/shops', 'AdminController@shops');
            $router->get('/reports/shops', 'AdminController@shopReport');
        });
    });
