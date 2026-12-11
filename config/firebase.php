<?php

/// Firebase (kreait/laravel-firebase) тохиргоо — зөвхөн push мэдэгдэлд (FCM).
///
/// Service account JSON: Firebase Console → Project settings → Service accounts →
/// "Generate new private key". Файлыг сервер дээр `storage/app/firebase/service-account.json`
/// болгож хадгална (эсвэл `.env`-д FIREBASE_CREDENTIALS-д бүтэн замыг бичнэ).
return [
    'credentials' => [
        'file' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),
        // Файл заагаагүй бол Google-ийн default credentials хайхгүй: тохируулаагүй
        // үед push зүгээр алгасагдана (App\Support\Push::enabled()).
        'auto_discovery' => false,
    ],

    'project_id' => env('FIREBASE_PROJECT_ID'),
];
