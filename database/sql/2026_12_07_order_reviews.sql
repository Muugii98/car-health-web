-- Захиалгын үнэлгээ, сэтгэгдэл: хэрэглэгч бараагаа хүлээн авсны дараа (completed | delivered)
-- нэг захиалгад нэг удаа 1–5 од, заавал биш сэтгэгдэл үлдээнэ. shops.rating / rating_count-ийг
-- эндээс дахин тооцоолно (OrderController::review).

-- 0. Шалгах: 0 гарна
SELECT COUNT(*) AS order_reviews_exists FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_reviews';

-- 1. Хүснэгт
CREATE TABLE `order_reviews` (
  `id`         BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `order_id`   BIGINT UNSIGNED  NOT NULL,
  `shop_id`    BIGINT UNSIGNED  NOT NULL,
  `user_id`    BIGINT UNSIGNED  NOT NULL,
  `rating`     TINYINT UNSIGNED NOT NULL,          -- 1..5
  `comment`    VARCHAR(500)     NULL,
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP        NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_reviews_order_unique` (`order_id`),
  KEY `order_reviews_shop_index` (`shop_id`, `id`),
  CONSTRAINT `order_reviews_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `order_reviews_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Дараа нь шалгах: 1 гарна
SELECT COUNT(*) AS order_reviews_exists FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_reviews';

-- Буцаах:
--   DROP TABLE `order_reviews`;
