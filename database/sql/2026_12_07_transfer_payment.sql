-- Шууд шилжүүлгийн төлбөрийн урсгал — DB өөрчлөлт.
-- Migration ашиглахгүй: DB-г Sequel Ace-ээр гараар өөрчилнө. Энэ файл бол хийгдсэн өөрчлөлтийн бүртгэл.
-- Зөвхөн нэмдэг (ADD/CREATE), одоо байгаа өгөгдөлд хүрэхгүй.
--
-- Production-д ажиллуулсан:
--   2026-12-07  1) orders багана, 2) order_status_logs
--   2026-12-07  3) shops банкны багана (2026_10_21_000003 migration серверт ажиллаагүй байсан)

-- ============================================================
-- 0) ШАЛГАХ — бүх утга 1 байх ёстой (шинэ код эдгээрийг шалгалтгүй ашиглана)
-- ============================================================
SELECT
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shops'  AND COLUMN_NAME = 'contact_phone')     AS shops_contact_phone,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shops'  AND COLUMN_NAME = 'lat')               AS shops_lat,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'offers' AND COLUMN_NAME = 'images')            AS offers_images,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shops'  AND COLUMN_NAME = 'bank_account')      AS shops_bank_account,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'reference_code')    AS orders_reference_code,
  (SELECT COUNT(*) FROM information_schema.TABLES  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_status_logs')                           AS order_status_logs;

-- ============================================================
-- 1) orders — дутуу талбарууд (status аль хэдийн бий)
-- ============================================================
ALTER TABLE `orders`
  ADD COLUMN `reference_code` VARCHAR(20)  NULL AFTER `payment_status`,
  ADD COLUMN `receipt_url`    VARCHAR(255) NULL AFTER `reference_code`,
  ADD COLUMN `paid_at`        TIMESTAMP    NULL DEFAULT NULL AFTER `receipt_url`,
  ADD COLUMN `confirmed_at`   TIMESTAMP    NULL DEFAULT NULL AFTER `paid_at`,
  ADD COLUMN `completed_at`   TIMESTAMP    NULL DEFAULT NULL AFTER `confirmed_at`,
  ADD UNIQUE KEY `orders_reference_code_unique` (`reference_code`);

-- ============================================================
-- 2) order_status_logs — төлвийн өөрчлөлт бүрийн лог
-- ============================================================
CREATE TABLE `order_status_logs` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`   BIGINT UNSIGNED NOT NULL,
  `from`       VARCHAR(30) NULL,                -- шинээр үүсэхэд NULL
  `to`         VARCHAR(30) NOT NULL,
  `changed_by` BIGINT NULL,                     -- users.id, систем (scheduler) бол NULL
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `order_status_logs_order_id_index` (`order_id`),
  CONSTRAINT `order_status_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3) shops — хэрэглэгч төлбөр шилжүүлэх данс
--    (contact_phone байхгүй бол AFTER хэсгийг хасна)
-- ============================================================
ALTER TABLE `shops`
  ADD COLUMN `bank_name`         VARCHAR(60)  NULL AFTER `contact_phone`,
  ADD COLUMN `bank_account`      VARCHAR(40)  NULL AFTER `bank_name`,
  ADD COLUMN `bank_account_name` VARCHAR(100) NULL AFTER `bank_account`;

-- Тест: дэлгүүрт данс оруулах (id-г солино)
-- UPDATE `shops` SET `bank_name` = 'Хаан банк', `bank_account` = '5000123456', `bank_account_name` = 'Тест' WHERE `id` = 1;

-- ============================================================
-- Буцаах (шаардлагатай бол л):
--   DROP TABLE `order_status_logs`;
--   ALTER TABLE `orders` DROP INDEX `orders_reference_code_unique`,
--     DROP COLUMN `reference_code`, DROP COLUMN `receipt_url`, DROP COLUMN `paid_at`,
--     DROP COLUMN `confirmed_at`, DROP COLUMN `completed_at`;
--   ALTER TABLE `shops` DROP COLUMN `bank_name`, DROP COLUMN `bank_account`, DROP COLUMN `bank_account_name`;
-- ============================================================
