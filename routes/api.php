<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/check-version', 'App\Http\Controllers\ApiController@checkAppVersion');

/// Мобайл апп (car-health) болон админ вэбийн нийтлэг endpoint-ууд.
/// baseUrl: http://car-health.mn/  →  /api/...
Route::namespace('App\Http\Controllers')
    ->prefix('car-health')
    ->group(function ($router) {
        $router->post('/upload', 'ApiController@upload');
        $router->post('/upload/delete', 'ApiController@deleteUploadFileToServer');
    });

/// Мобайл аппын бүртгэл / нэвтрэлт: /api/auth/*
Route::namespace('App\Http\Controllers')
    ->prefix('auth')
    ->group(function ($router) {
        $router->get('/role', 'AuthApiController@roles');
        $router->post('/send-code', 'AuthApiController@sendCode');
        $router->post('/verify-phone', 'AuthApiController@verifyPhone');
        $router->post('/forgot-password', 'AuthApiController@forgotPassword');
        $router->post('/reset-password', 'AuthApiController@resetPassword');
        $router->post('/register', 'AuthApiController@register');
        $router->post('/login', 'AuthApiController@login');
        $router->get('/me', 'AuthApiController@me');
        $router->post('/delete', 'AuthApiController@delete');
    });

/// Мобайл аппын профайл: /api/profile/*4
Route::namespace('App\Http\Controllers')
    ->prefix('profile')
    ->group(function ($router) {
        $router->post('/update', 'ProfileController@update');
    });

/// Хүргэлтийн хаяг: /api/address/*
Route::namespace('App\Http\Controllers')
    ->prefix('address')
    ->group(function ($router) {
        $router->get('/list', 'AddressController@list');
        $router->post('/save', 'AddressController@save');
        $router->post('/default', 'AddressController@setDefault');
        $router->post('/delete', 'AddressController@delete');
    });

/// Хэрэглэгчийн гараж: /api/car/*
Route::namespace('App\Http\Controllers')
    ->prefix('car')
    ->group(function ($router) {
        $router->get('/catalog', 'CarController@catalog');
        $router->get('/list', 'CarController@list');
        $router->post('/save', 'CarController@save');
        $router->post('/default', 'CarController@setDefault');
        $router->post('/delete', 'CarController@delete');
    });

/// Мэдэгдэл: /api/notification/*
Route::namespace('App\Http\Controllers')
    ->prefix('notification')
    ->group(function ($router) {
        $router->get('/list', 'NotificationController@list');
        $router->post('/read', 'NotificationController@read');
        $router->post('/read-all', 'NotificationController@readAll');
    });

/// Утасны push токен (Firebase Cloud Messaging): /api/device/*
Route::namespace('App\Http\Controllers')
    ->prefix('device')
    ->group(function ($router) {
        $router->post('/token', 'DeviceController@register');
        $router->post('/token/delete', 'DeviceController@remove');
    });

/// Апп-ын агуулга (Тусламж гэх мэт): /api/content/*
Route::namespace('App\Http\Controllers')
    ->prefix('content')
    ->group(function ($router) {
        $router->get('/help', 'ContentController@help');
        $router->get('/legal', 'ContentController@legal');
    });

/// Сэлбэгийн ангилал: /api/category/*
Route::namespace('App\Http\Controllers')
    ->prefix('category')
    ->group(function ($router) {
        $router->get('/list', 'CategoryController@list');
    });

/// Сэлбэгийн хүсэлт: /api/request/*
Route::namespace('App\Http\Controllers')
    ->prefix('request')
    ->group(function ($router) {
        $router->get('/list', 'RequestController@list');
        $router->post('/create', 'RequestController@create');
        $router->get('/offers', 'RequestController@offers');
    });

/// Гомдол мэдээлэх, блоклох: /api/report/*
Route::namespace('App\Http\Controllers')
    ->prefix('report')
    ->group(function ($router) {
        $router->post('/create', 'ReportController@create');
    });

/// Захиалга: /api/order/*
Route::namespace('App\Http\Controllers')
    ->prefix('order')
    ->group(function ($router) {
        $router->get('/list', 'OrderController@list');
        $router->post('/create', 'OrderController@create');
        $router->get('/detail', 'OrderController@detail');
        $router->post('/paid', 'OrderController@paid');
        $router->post('/receipt', 'OrderController@receipt');
        $router->post('/complete', 'OrderController@complete');
        $router->post('/review', 'OrderController@review');
    });

/// Дэлгүүрийн тал (ирсэн хүсэлт, үнийн санал): /api/shop/*
Route::namespace('App\Http\Controllers')
    ->prefix('shop')
    ->group(function ($router) {
        $router->get('/requests', 'ShopRequestController@requests');
        $router->post('/offer', 'ShopRequestController@offer');
        $router->get('/orders', 'ShopRequestController@orders');
        $router->post('/order/status', 'ShopRequestController@orderStatus');
        $router->post('/order/confirm-paid', 'ShopRequestController@confirmPaid');
        $router->get('/report', 'ShopRequestController@report');
        $router->get('/products', 'ShopProductController@list');
        $router->post('/product/save', 'ShopProductController@save');
        $router->post('/product/delete', 'ShopProductController@delete');
        $router->get('/bank-request', 'ShopBankController@show');
        $router->post('/bank-request', 'ShopBankController@create');
        $router->post('/bank-request/cancel', 'ShopBankController@cancel');
    });
