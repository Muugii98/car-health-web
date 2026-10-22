-- Апп-д харагдах агуулга (Тусламж: түгээмэл асуулт, холбоо барих мэдээлэл)
CREATE TABLE IF NOT EXISTS `contents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(30) NOT NULL COMMENT 'faq | contact',
  `audience` varchar(20) NOT NULL DEFAULT 'all' COMMENT 'user | shop | all',
  `title` varchar(255) NOT NULL COMMENT 'faq: асуулт; contact: шошго',
  `body` text COMMENT 'faq: хариулт; contact: утга',
  `icon` varchar(40) DEFAULT NULL COMMENT 'contact: call | sms',
  `sort` int unsigned NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contents_type_audience_status_index` (`type`,`audience`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contents` (`type`, `audience`, `title`, `body`, `icon`, `sort`) VALUES
('faq', 'user', 'Хүсэлт хэрхэн илгээх вэ?', 'Нүүр хуудсан дээрх "Хүсэлт илгээх" товчийг дарж сэлбэгийнхээ нэр, машинаа сонгоно. Дэлгүүрүүд танд үнийн санал ирүүлнэ.', NULL, 1),
('faq', 'user', 'Үнийн саналыг хэрхэн сонгох вэ?', '"Миний хүсэлтүүд" хэсгээс саналуудыг харьцуулж, танд тохирохыг сонгон төлбөр хийнэ.', NULL, 2),
('faq', 'user', 'Бонус оноо гэж юу вэ?', 'Захиалга бүрийн 1% бонус оноо болж хэтэвчинд тань хуримтлагдана.', NULL, 3),
('faq', 'user', 'Хэтэвчээ хэрхэн цэнэглэх вэ?', 'Профайл хэсгийн "+ Цэнэглэх" товчийг дарж дүнгээ оруулна.', NULL, 4),
('faq', 'shop', 'Санал хэрхэн илгээх вэ?', 'Нүүр хуудсан дээрх хүсэлтийг нээж "Санал илгээх" товчийг дараад үнээ оруулна.', NULL, 5),
('faq', 'shop', 'Илгээсэн саналаа хаанаас харах вэ?', 'Нүүр хуудасны "Санал илгээсэн" таб дээр харагдана.', NULL, 6),
('faq', 'shop', 'Бараагаа хэрхэн нэмэх вэ?', 'Профайл → Барааны жагсаалт хэсэгт "+ Бараа нэмэх" товчийг дарна.', NULL, 7),
('faq', 'shop', 'Дэлгүүрийн мэдээллээ хэрхэн засах вэ?', 'Профайл → Дэлгүүрийн мэдээлэл хэсгээс нэр, байршил, тайлбараа шинэчилнэ.', NULL, 8),
('contact', 'all', 'Утас', '77001122', 'call', 1),
('contact', 'all', 'И-мэйл', 'support@car-health.mn', 'sms', 2);
