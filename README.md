# car-health-web

Car Health (Автомашины эрүүл мэнд / сэлбэг) системийн админ веб + мобайл аппын backend API.
Laravel 9 + Vue 2 (iView) + `lambda-platform/lambda-laravel`. Бүтэц нь `fat-admin`-тай ижил.

- Мобайл апп: `../../app/car-health` (Flutter), `baseUrl = http://car-health.mn/`
- Админ SPA: `/admin` (`resources/assets/admin`), API: `/api/*` (`routes/api.php`)

## Эхлүүлэх
```
composer install        # vendor аль хэдийн хуулагдсан бол алгасна
npm install
php artisan migrate --seed   # DB: .env дахь DB_* (car_health)
npm run lproduction && npm run dev   # lambda platform + admin bundle
```
Dev: `npm run start`.

## Шинэ SPA хуудас нэмэх
1. `resources/assets/admin/pages/<name>/views/index.vue`
2. `router.js`-д route, `store/store.js`-д Vuex module бүртгэх.
