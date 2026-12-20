-- Хэрэглэгчийн контентод гомдол мэдээлэх, хэрэглэгч блоклох (Google Play UGC бодлого,
-- App Store 1.2 шаардлага).
--  content_reports — апп-аас ирсэн гомдол (үнийн санал эсвэл хүсэлт дээр). Админ
--                    `status`-ыг 0 → 1 (шалгасан) болгоно.
--  user_blocks     — блоклосон хэрэглэгч. Хоёр тал бие биенийхээ хүсэлт/саналыг
--                    харахгүй, мэдэгдэл авахгүй (RequestController, ShopRequestController).
-- Хүснэгт үүсэхээс өмнө ч апп ажиллана (код Schema::hasTable шалгадаг).

-- 0. Шалгах: хоёулаа 0 гарна
SELECT TABLE_NAME FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('content_reports', 'user_blocks');

-- 1. Гомдол
CREATE TABLE IF NOT EXISTS `content_reports` (
  `id`             BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `reporter_id`    BIGINT UNSIGNED  NOT NULL,            -- гомдол гаргасан хэрэглэгч
  `target_type`    VARCHAR(20)      NOT NULL,            -- offer | request
  `target_id`      BIGINT UNSIGNED  NOT NULL,
  `target_user_id` BIGINT UNSIGNED  NULL,                -- контентын эзэн
  `reason`         VARCHAR(40)      NOT NULL,            -- spam | offensive | fraud | other
  `note`           VARCHAR(500)     NULL,
  `status`         TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- 0 шинэ, 1 шалгасан
  `created_at`     TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP        NULL,
  PRIMARY KEY (`id`),
  KEY `content_reports_status_index` (`status`, `id`),
  KEY `content_reports_target_index` (`target_type`, `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Блок
CREATE TABLE IF NOT EXISTS `user_blocks` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         BIGINT UNSIGNED NOT NULL,             -- блоклосон
  `blocked_user_id` BIGINT UNSIGNED NOT NULL,             -- блоклогдсон
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_blocks_pair_unique` (`user_id`, `blocked_user_id`),
  KEY `user_blocks_blocked_index` (`blocked_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Дараа нь шалгах: хоёулаа гарна
SELECT TABLE_NAME FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('content_reports', 'user_blocks');

-- Шинэ гомдлуудыг харах (админ):
-- SELECT * FROM content_reports WHERE status = 0 ORDER BY id DESC;
-- Шалгасан гэж тэмдэглэх:
-- UPDATE content_reports SET status = 1, updated_at = NOW() WHERE id = ?;

-- Буцаах:
-- DROP TABLE `content_reports`; DROP TABLE `user_blocks`;
