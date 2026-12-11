-- Дэлгүүрийн банкны данс солих хүсэлт — DB өөрчлөлт.
-- Migration ашиглахгүй: Sequel Ace-ээр гараар ажиллуулна. Энэ файл бол өөрчлөлтийн бүртгэл.
-- Зөвхөн шинэ хүснэгт үүсгэнэ, одоо байгаа өгөгдөлд хүрэхгүй.
--
-- Яагаад: дансыг дэлгүүр апп дээрээс шууд солих боломжтой бол (жишээ нь бүртгэл нь хакердагдвал)
-- хэрэглэгчдийн төлбөр өөр данс руу орох эрсдэлтэй. Иймд:
--   * дэлгүүрийг (данстай нь) админ панелаас бүртгэнэ;
--   * дараа нь данс солих бол дэлгүүр апп-аас хүсэлт илгээж, админ батална;
--   * батлах хүртэл хэрэглэгчдэд хуучин данс харагдсаар байна.
--
-- Production-д ажиллуулсан:
--   (хараахан ажиллуулаагүй)

-- ============================================================
-- 0) ШАЛГАХ — 0 байх ёстой (хүснэгт хараахан байхгүй)
-- ============================================================
SELECT COUNT(*) AS shop_bank_requests_exists
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shop_bank_requests';

-- ============================================================
-- 1) shop_bank_requests
-- ============================================================
CREATE TABLE `shop_bank_requests` (
  `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id`               BIGINT UNSIGNED NOT NULL,
  -- Хүссэн шинэ данс
  `bank_name`             VARCHAR(60)  NOT NULL,
  `bank_account`          VARCHAR(40)  NOT NULL,
  `bank_account_name`     VARCHAR(100) NOT NULL,
  -- Хүсэлт гаргах үеийн хуучин данс (аудит: юуг юугаар сольсон нь үлдэнэ)
  `old_bank_name`         VARCHAR(60)  NULL,
  `old_bank_account`      VARCHAR(40)  NULL,
  `old_bank_account_name` VARCHAR(100) NULL,
  `note`                  VARCHAR(255) NULL,                     -- дэлгүүрийн тайлбар (яагаад солих)
  `status`                VARCHAR(20)  NOT NULL DEFAULT 'pending', -- pending | approved | rejected | cancelled
  `admin_note`            VARCHAR(255) NULL,                     -- татгалзсан шалтгаан г.м.
  `requested_by`          BIGINT NULL,                           -- users.id (дэлгүүрийн эзэн)
  `reviewed_by`           BIGINT NULL,                           -- users.id (админ)
  `reviewed_at`           TIMESTAMP NULL,
  `created_at`            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `shop_bank_requests_shop_status_index` (`shop_id`, `status`),
  KEY `shop_bank_requests_status_index` (`status`),
  CONSTRAINT `shop_bank_requests_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2) ШАЛГАХ — 1 байх ёстой
-- ============================================================
SELECT COUNT(*) AS shop_bank_requests_exists
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shop_bank_requests';

-- ============================================================
-- ROLLBACK (шаардлагатай үед л)
-- ============================================================
-- DROP TABLE `shop_bank_requests`;
