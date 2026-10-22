-- Migration 000002 + 000003-ийн гар SQL хувилбар (Sequel Ace → Query таб).
-- Хэрэв `php artisan migrate` ажиллуулах бол энийг ажиллуулж БОЛОХГҮЙ (давхардана).

-- 000002: эрх 2 = хэрэглэгч, 3 = дэлгүүр
INSERT INTO roles (id, name, display_name)
SELECT 2, 'user', 'Хэрэглэгч' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE id = 2 OR name = 'user');
INSERT INTO roles (id, name, display_name)
SELECT 3, 'shop', 'Дэлгүүр' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE id = 3 OR name = 'shop');

-- 000003: аппын хувилбар шалгах
CREATE TABLE app_version (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  version VARCHAR(40) NOT NULL,
  platform_type VARCHAR(20) NOT NULL,
  is_accepted TINYINT(1) NOT NULL DEFAULT 1,
  is_checking TINYINT(1) NOT NULL DEFAULT 0,
  required_update TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at TIMESTAMP NULL,
  UNIQUE KEY app_version_version_platform_type_unique (version, platform_type)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE app_version_config (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  playstore_link VARCHAR(255) NULL,
  appstore_link VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO app_version (version, platform_type) VALUES ('1.0.0+1', 'android'), ('1.0.0+1', 'ios');
INSERT INTO app_version_config (playstore_link, appstore_link) VALUES ('', '');

-- `php artisan migrate` дараа нь ажиллуулахгүй бол Laravel эдгээрийг хүлээж үзнэ.
-- Гараар ажиллуулсан бол migrations хүснэгтэд бүртгэнэ:
INSERT INTO migrations (migration, batch)
SELECT '2026_10_14_000002_seed_car_health_roles', MAX(batch) + 1 FROM migrations;
INSERT INTO migrations (migration, batch)
SELECT '2026_10_14_000003_create_app_version_tables', MAX(batch) FROM migrations;
