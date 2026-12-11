# Шууд шилжүүлгийн төлбөрийн урсгал — backend өөрчлөлт

Огноо: 2026-12-07. Төлөв: **backend production-д deploy хийгдсэн (хэрэглэгч, гараар), DB-ийн SQL Sequel Ace-д ажилласан.**
Хэрэглэгчид хараахан ашиглаж эхлээгүй, emulator дээр тестлэж байна.

**DB-г migration-гүйгээр удирдана**: өөрчлөлт бүрийг `database/sql/`-д огноотой SQL файл болгож хадгалаад
Sequel Ace-ээр ажиллуулна. `php artisan migrate` ашиглахгүй, `migrations` хүснэгтэд бүртгэхгүй.
Flutter апп: хэрэглэгчийн тал (4-р алхам) хийгдсэн — `../car-haelth-app/TRANSFER_PAYMENT_CHANGES.md`. Дэлгүүрийн тал (5-р алхам) хийгдээгүй.

## Урсгал

Хэрэглэгч төлбөрийн системээр дамжихгүй, дэлгүүрийн данс руу шууд шилжүүлнэ.

```
(санал сонгож "Баталгаажуулах")      pending          ← хэрэглэгч, reference_code үүснэ
"Төлбөр хийлээ" (+ гүйлгээний зураг)  → paid_by_user   ← хэрэглэгч
"Хүлээн авлаа"                       → confirmed_paid ← дэлгүүр (payment_status = paid)
"Бараагаа авлаа"                     → completed      ← хэрэглэгч
24 цаг баталгаажуулаагүй             сануулга дэлгүүрт (нэг удаа)
48 цаг баталгаажуулаагүй             → disputed       ← систем (scheduler)
disputed үед "Хүлээн авлаа"          → confirmed_paid ← дэлгүүр
```

Зөвшөөрөгдөх шилжилтүүд `App\Support\OrderFlow::TRANSITIONS`-д (хэрэглэгч / дэлгүүр / систем тус бүрээр).
Шилжилт бүрийг `order_status_logs`-д бичнэ. Зэрэг ирсэн хүсэлтээс сэргийлж `UPDATE ... WHERE status = <хуучин>` хийдэг.

**Хуучин захиалгууд** (`paid → shipped → delivered`) хэвээр, `POST /api/shop/order/status`-оор явна (одоо лог бичдэг болсон).

## Гаргасан шийдвэрүүд (1-р алхмын санал)

1. Шинэ захиалга хуучин `shipped/delivered` алхмыг ашиглахгүй; шинэ төлвүүдээр явна. Хуучин захиалгад хүрээгүй.
2. `/api/order/create` захиалгыг шууд `paid` биш, `pending` + `reference_code`-той үүсгэдэг болсон.
3. Захиалга "Баталгаажуулах" дарахад үүснэ (санал `accepted`, бусад `rejected`, хүсэлт `accepted`).
4. Дэлгүүрийн нэрийг серверээс нууна (зөвхөн UI-д нуувал JSON-оор задарна).

## DB өөрчлөлт

| Объект | Өөрчлөлт |
|---|---|
| `orders` | **нэмсэн**: `reference_code` (VARCHAR 20, unique), `receipt_url`, `paid_at`, `confirmed_at`, `completed_at`. `status` аль хэдийн байсан. |
| `order_status_logs` | **шинэ хүснэгт**: `id`, `order_id` (FK orders), `from`, `to`, `changed_by` (users.id, систем бол NULL), `created_at` |
| `shops` | **нэмсэн**: `bank_name` (60), `bank_account` (40), `bank_account_name` (100). Кодод `2026_10_21_000003` migration байсан ч production-д ажиллаагүй байсныг 2026-12-07 гараар нэмсэн. |

Файл: `database/sql/2026_12_07_transfer_payment.sql` — шалгах query, 3 өөрчлөлт, буцаах SQL.
Энэ ажилд нэмсэн migration файлыг (`2026_12_07_000001_...`) устгасан. Хуучин migration файлуудад хүрээгүй.

`bank_account_iban` багана нэмээгүй (код ч ашигладаггүй).

## API өөрчлөлт

### Хэрэглэгч
| Endpoint | Өөрчлөлт |
|---|---|
| `GET /api/request/offers` | **Өөрчилсөн.** `shop` = `{name: "Дэлгүүр A", rating, rating_count, sales_count}` л. Нэр, logo, утас, хаяг, дүүрэг, lat/lng, shop id **илгээхгүй**. Үсэг санал ирсэн дарааллаар (үнээр эрэмбэлэхэд солигдохгүй). Санал бүрт `order_id` (энэ саналаар үүссэн захиалга, үгүй бол null). `sales_count` = `completed` + хуучин `delivered` захиалгын тоо. |
| `POST /api/order/create` | **Өөрчилсөн.** `offer_id, [delivery]`. Дэлгүүрийн данс бүрэн биш бол татгалзана. `pending`, `payment_status=unpaid`, `reference_code` (CH-12345)-тэй үүсгэж, лог бичнэ. Хариу = `order/detail`-тэй ижил. `method` параметрийг ашиглахаа больсон. |
| `GET /api/order/detail?id=` | **Шинэ.** Захиалга + `shop{id,name,logo,phone,address,lat,lng}` + `bank{name,account,account_name}` + `reference_code`, `receipt_url`, `paid_at`, `confirmed_at`, `completed_at`. Зөвхөн эзэн нь. |
| `POST /api/order/paid` | **Шинэ.** `id, [receipt]` (`/api/car-health/upload`-ийн URL). `pending → paid_by_user`. Дэлгүүрт мэдэгдэл (`type=payment`). |
| `POST /api/order/complete` | **Шинэ.** `id`. `confirmed_paid → completed`. Дэлгүүрт мэдэгдэл. |
| `GET /api/order/list` | `reference_code`, `shop.phone` нэмсэн (өмнө нь `shop.phone` ирдэггүй байсан тул апп дээрх "Залгах" ажилладаггүй байсан). |

### Дэлгүүр
| Endpoint | Өөрчлөлт |
|---|---|
| `POST /api/shop/offer` | Банкны мэдээлэл (`bank_name`, `bank_account`, `bank_account_name`) бүрэн биш бол татгалзана: `{status:false, code:"bank_required", msg}`. Хэрэглэгчид очих мэдэгдлээс дэлгүүрийн нэрийг хассан. |
| `POST /api/shop/order/confirm-paid` | **Шинэ.** `id`. `paid_by_user`/`disputed → confirmed_paid`, `payment_status=paid`. Хэрэглэгчид мэдэгдэл. Хариу = `shop/orders`-той ижил. |
| `GET /api/shop/orders` | `reference_code`, `receipt_url`, `paid_at` нэмсэн. |
| `POST /api/shop/order/status` | Хуучин урсгал хэвээр, одоо `order_status_logs`-д бичдэг. |
| `POST /api/profile/update` | `bank_name` (≤60), `bank_account` (4–40 үсэг/тоо), `bank_account_name` (≤100) хүлээж авна. Нэгийг нь илгээвэл гурвууланг шаардана; key илгээгээгүй бол өөрчлөгдөхгүй. |
| `GET /api/auth/me` (payload) | `shop`-д `bank_name`, `bank_account`, `bank_account_name` нэмсэн (дэлгүүр өөрийнхөө мэдээллийг засахад). |

### Админ
`AdminController`: идэвхтэй захиалгад `paid_by_user`, `confirmed_paid`, `disputed`-ийг; дууссанд `completed`-ийг нэмсэн (dashboard, захиалгын бүлэг, дэлгүүрийн тайлан, дэлгүүрийн жагсаалт). Vue талд өөрчлөлт хийгээгүй — төлвийн шошго шинэ утгыг түүхий байдлаар харуулж болзошгүй.

## Scheduler

- `app/Console/Commands/OrderPaymentReminders.php` — `php artisan orders:payment-reminders`
  - `paid_by_user` + `paid_at` ≥ 48 цаг → `disputed` (changed_by = NULL), хэрэглэгч ба дэлгүүрт мэдэгдэл.
  - `paid_by_user` + `paid_at` ≥ 24 цаг → дэлгүүрт нэг удаа сануулга (`notifications.type = payment_reminder`).
- `app/Console/Kernel.php` — цаг тутам, `withoutOverlapping()`.
- **Серверт cron заавал хэрэгтэй** (одоо байхгүй):
  ```
  * * * * * cd /home/bits/web/car-health.mn/public_html && php artisan schedule:run >> /dev/null 2>&1
  ```

## Өөрчлөгдсөн файлууд

Шинэ:
- `app/Support/OrderFlow.php` — төлөв, шилжилтийн эрх, лог, `reference_code`, мэдэгдэл
- `app/Console/Commands/OrderPaymentReminders.php`
- `database/sql/2026_12_07_transfer_payment.sql`
- `TRANSFER_PAYMENT_CHANGES.md` (энэ файл)

Засварласан:
- `app/Http/Controllers/OrderController.php` — create (pending), detail, paid, complete, list
- `app/Http/Controllers/RequestController.php` — offers (нэргүй дэлгүүр, sales_count, order_id)
- `app/Http/Controllers/ShopRequestController.php` — offer (банк шалгах), confirmPaid, orders (шинэ талбар), orderStatus (лог)
- `app/Http/Controllers/ProfileController.php` — банкны талбар хадгалах
- `app/Http/Controllers/AuthApiController.php` — payload-д банкны талбар
- `app/Http/Controllers/AdminController.php` — шинэ төлвүүдийг тоололд
- `app/Console/Kernel.php` — scheduler
- `routes/api.php` — 4 шинэ route

## Deploy (гараар, PhpStorm)

- [x] DB: `database/sql/2026_12_07_transfer_payment.sql` (1–3)
- [x] Код: `app/Support/OrderFlow.php`, `app/Console/Commands/OrderPaymentReminders.php`, `app/Console/Kernel.php`,
      `app/Http/Controllers/{Order,Request,ShopRequest,Profile,AuthApi,Admin}Controller.php`, `routes/api.php`
- [x] Шалгалт: шинэ endpoint-ууд нэвтрэлтгүй дуудахад 401 JSON буцааж байна (route, PHP синтакс зөв)
- [ ] Серверт `schedule:run` cron нэмэх (24/48 цагийн сануулга)
- [ ] Дэлгүүрүүд банкны мэдээллээ оруулах — оруулаагүй дэлгүүр санал илгээж чадахгүй

## Шалгаагүй зүйлс

- Локал дээр PHP суугаагүй тул тест ажиллуулаагүй; production дээр зөвхөн 401 хариугаар шалгасан.
- Нэвтэрсэн бүтэн урсгал (сонгох → шилжүүлэх → хүлээн авах → дуусгах) шалгагдаагүй.
- SQL-ийг хэрэглэгч Sequel Ace-д ажиллуулсан; үр дүнг би шалгаагүй.

## Дэлгүүр, засварын газраар өөрөө бүртгүүлэхийг хаасан (2026-12-07)

Банкны данс аюулгүй байдлын улмаас дэлгүүр, засварын газрыг цаашид зөвхөн админ панелаас бүртгэнэ.

- `AuthApiController`: шинэ `SIGNUP_ROLES = [ROLE_USER]`.
  - `GET /api/auth/role` зөвхөн хэрэглэгчийн эрхийг буцаана (хуучин апп-д ч дэлгүүр сонголт харагдахгүй).
  - `POST /api/auth/register` role 3/5 (хуучин апп-ын role 1) ирвэл
    `{"status":false,"msg":"Дэлгүүр, засварын газрыг админ бүртгэнэ. Бидэнтэй холбогдоно уу."}`.
  - Нэвтрэх (`APP_ROLES`) өөрчлөгдөөгүй — бүртгэлтэй дэлгүүрүүд хэвийн нэвтэрнэ.
- Дахин нээх бол `SIGNUP_ROLES`-д `ROLE_SHOP`, `ROLE_REPAIR` нэмнэ (апп-д `RegisterController.businessSignup`).
- Deploy: зөвхөн `app/Http/Controllers/AuthApiController.php`. DB өөрчлөлтгүй.

## Админаас дэлгүүр бүртгэх, данс солихыг админ батлах (2026-12-07)

Дэлгүүр апп-аас дансаа шууд засахгүй. Данс солих хүсэлт илгээж, админ батлахад л солигдоно.
Хакердсан дэлгүүрийн бүртгэлээр хэрэглэгчийн төлбөрийг өөр данс руу чиглүүлэхээс сэргийлнэ.

**DB:** `database/sql/2026_12_07_shop_bank_requests.sql` нь `shop_bank_requests` хүснэгт үүсгэнэ. Хэрэглэгч ажиллуулсан.

**Админ эрхийн шалгалт:**
- Шинэ `app/Http/Middleware/AdminOnly.php` (`admin`, role 4).
- `/admin/*` бүхэлдээ `['jwt', 'admin']` middleware-тэй боллоо.
- Өмнө нь зөвхөн `jwt` байсан тул апп-ын хэрэглэгчийн token-оор админ API дуудаж болох байсан.
- Админ бус хэрэглэгчид:
  - API → 403 JSON `Админ эрх шаардлагатай`;
  - хуудас → 403.

**Админ API** (`AdminShopController`):

| Method | Зам | Юу хийх |
|---|---|---|
| POST | `/admin/api/shops` | Шинэ дэлгүүр/засвар бүртгэнэ. Талбарууд: `phone`, `password` (≥6), `name`, `role` (3 \| 5), `shop_name`, `shop_address`, [`shop_phone`, `district`, `description`], `bank_name`, `bank_account`, `bank_account_name`. Төлөв `active` болно. |
| GET | `/admin/api/shops/{id}` | Дэлгэрэнгүй: данс, эзэмшигч, `pending_bank_request`. |
| POST | `/admin/api/shops/{id}` | Засна (`status`, данс, [`password`]). Данс шууд солигдвол хүлээгдэж буй хүсэлтүүд `cancelled` болно. |
| GET | `/admin/api/bank-requests?status=pending` | Хүсэлтийн жагсаалт: шинэ данс, `old_*` (хүсэлтийн үеийн), `current_*` (одоогийн). |
| POST | `/admin/api/bank-requests/{id}/approve` | Баталж дэлгүүрийн дансыг шинэчилнэ, дэлгүүрт мэдэгдэл илгээнэ. [`admin_note`] |
| POST | `/admin/api/bank-requests/{id}/reject` | Татгалзана, дэлгүүрт мэдэгдэл илгээнэ. `admin_note` заавал. |

Мэдэгдэл нь `type='shop'`, `ref_type='bank_request'` утгатай.

**Апп API** (`ShopBankController`, дэлгүүр/засвар):

| Method | Зам | Юу хийх |
|---|---|---|
| GET | `/api/shop/bank-request` | Сүүлийн хүсэлт (эсвэл `null`). |
| POST | `/api/shop/bank-request` | `bank_name`, `bank_account`, `bank_account_name`, [`note`]. Нэг л pending хүсэлт байна; одоогийн данстай ижил бол татгалзана. |
| POST | `/api/shop/bank-request/cancel` | Хүлээгдэж буй хүсэлтээ цуцална. |

- Батлагдах хүртэл хэрэглэгчдэд хуучин данс харагдана.
- `POST /api/profile/update` дансны талбаруудыг **үл тооно**. Хуучин апп илгээсэн ч алдаа гарахгүй, зүгээр л хадгалахгүй.
- `bank_required` мессеж данс бүртгүүлэх хүсэлт рүү чиглүүлдэг боллоо.

**Deploy файлууд:**
- `app/Http/Middleware/AdminOnly.php` (шинэ)
- `app/Http/Kernel.php`
- `app/Http/Controllers/AdminShopController.php` (шинэ)
- `app/Http/Controllers/ShopBankController.php` (шинэ)
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/ShopRequestController.php`
- `app/Http/Controllers/AuthApiController.php` (зөвхөн тайлбар)
- `routes/web.php`
- `routes/api.php`

**Шалгаагүй:**
- PHP локал дээр байхгүй тул синтаксыг deploy-ийн дараа API-аар шалгана.
- Админ вэб (Vue) болон Flutter талын өөрчлөлт дараагийн алхмууд.

### Админ вэб (Vue): дэлгүүр нэмэх/засах, дансны хүсэлт

- `pages/shops/views/ShopForm.vue` (шинэ): дэлгүүр нэмэх / засах цонх.
  - Нэвтрэх утас, нууц үг, төрөл (дэлгүүр / засвар), дэлгүүрийн мэдээлэл, данс.
  - Засах үед төлөв (pending / active / blocked) болон шинэ нууц үгийг сольж болно.
  - Дэлгүүр данс солих хүсэлттэй бол анхааруулга харуулна.
- `pages/shops/views/index.vue`:
  - "Дэлгүүр нэмэх" товч, мөр бүрт "Засах" товч.
  - Нэвтрэх утас, данс, "Солих хүсэлттэй" шошго харагдана.
  - Эдгээрт зориулж `AdminController::shops()` нь данс болон `pending_bank_requests`-ийг буцаадаг боллоо.
- `pages/bank-requests/views/index.vue` (шинэ, `/bank-requests`):
  - Хүсэлтүүдийг төлвөөр шүүнэ.
  - Одоогийн ба шинэ дансыг харьцуулна.
  - Батлах (баталгаажуулах цонхтой), татгалзах (шалтгаан заавал).
- `pages/common/format.js`:
  - Шилжүүлгийн төлвүүдийн нэр нэмсэн (`paid_by_user` гэх мэт түүхий утгаар харагдаж байсан).
  - Шинээр `shopRole`, `bankRequestStatus`, `bankText`.
- `pages/orders/views/index.vue`: шүүлтүүрт шилжүүлгийн төлвүүдийг нэмсэн.
- Цэс (`vb_schemas`) DB-д байдаг: "Дэлгүүрүүд" цэсийг crud хуудаснаас `/shops` руу шилжүүлж, "Дансны хүсэлт" цэс нэмнэ (SQL тусад нь).
- Build: `npm install && npm run prod`. Локал дээр node байхгүй тул энд build шалгаагүй.
- Цэсний SQL: `database/sql/2026_12_07_admin_menu_shops.sql`. "Дэлгүүрүүд" цэс `/shops` руу шилжиж, "Дансны хүсэлт" цэс нэмэгдэнэ (эрхийн хамт).
- Дансны хүсэлт хуудсанд "Холбоо барих" багана нэмсэн: хариуцсан хүн, утас (`tel:` холбоос), нэвтрэх утас. "Дэлгүүр" баганад төрөл, дүүрэг, хаяг харагдана. Батлах цонхонд мөн утас харагдана. `AdminShopController::bankRequests` нь `shop_address`, `shop_district`, `shop_role`-ийг нэмж буцаадаг боллоо.
- Build-ийн тэмдэглэл: локал `public/mix-manifest.json`-д Lambda-ийн мөрүүд байвал `mix.version()` локал дээр байхгүй Lambda файлуудыг хэшлэх гээд унана. Иймд manifest-ийг түр зайлуулж build хийгээд, серверийн manifest-ийн админы 2 мөрийн `id`-г шинэ файлын md5-аар солино.

### `/api/order/detail`: дэлгүүрийн үнэлгээ

`OrderController` нь `shop.rating`, `shop.rating_count`, `shop.sales_count`-ийг буцаадаг болсон. `sales_count` нь дууссан (`completed` | `delivered`) захиалгын тоо. Апп төлбөр шилжүүлэх хуудсанд эдгээрийг харуулна. Deploy: `app/Http/Controllers/OrderController.php`.

## Захиалгын үнэлгээ, сэтгэгдэл (2026-12-07)

**DB:** `database/sql/2026_12_07_order_reviews.sql`. `order_reviews` хүснэгт:
- `order_id` UNIQUE (нэг захиалгад нэг үнэлгээ);
- `shop_id`, `user_id`;
- `rating` 1–5, `comment` ≤500.

**API:** `POST /api/order/review` (`id`, `rating`, [`comment`]).
- Зөвхөн захиалгын эзэн, төлөв нь `completed` эсвэл `delivered` үед өгнө. Давхар өгөхийг хориглоно.
- Transaction дотор дэлгүүрийн мөрийг түгжээд `shops.rating` (дундаж, 1 оронтой) болон `rating_count`-ийг бүх үнэлгээнээс дахин тооцоолно.
- Дэлгүүрт "Шинэ үнэлгээ: ★★★★" мэдэгдэл илгээнэ.
- Хариунд захиалгын дэлгэрэнгүйг буцаана.

**Бусад өөрчлөлт:**
- `GET /api/order/detail` нь `review` ({`rating`, `comment`, `created_at`} эсвэл `null`)-ийг буцаана.
- `GET /api/order/list` нь `review_rating`-ийг буцаана.
- Хоёулаа `Schema::hasTable('order_reviews')` шалгалттай тул SQL ажиллахаас өмнө ч эвдрэхгүй.

**Deploy (SQL ажиллуулсны дараа):**
- `app/Http/Controllers/OrderController.php`
- `routes/api.php`
