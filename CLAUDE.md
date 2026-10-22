# CLAUDE.md

Car Health: Laravel 9 + Vue 2 админ веб ба Flutter мобайл аппын (`../../app/car-health`) backend. `fat-admin`-ийн бүтцээр үүсгэсэн (lambda-platform, iView, `DB::table()` + `deleted_at`).

- Production baseUrl: `http://car-health.mn/` (API: `/api/*`, админ: `/admin`).
- SPA: `resources/assets/admin` (router.js, store/store.js, pages/). Build: `npm run start` / `npm run lproduction`.
- Домэйн (хүснэгт, role, workflow) тодорхойлогдоогүй — нэмэхдээ энд тэмдэглэнэ.
