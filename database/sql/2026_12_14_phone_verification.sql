-- Утасны дугаар баталгаажуулах код.
-- Бүртгүүлэх дармагц хэрэглэгч `status = 0`-той (идэвхгүй), `verified_code`-д
-- 6 оронтой кодтой нь үүснэ. Утас баталгаажмагц `status` нь 1 болж, код арилна.
-- Багана аль хэдийн байвал дахин үүсгэхгүй.
SET @exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'verified_code');
SET @sql := IF(@exists = 0,
    'ALTER TABLE `users` ADD COLUMN `verified_code` varchar(10) DEFAULT NULL AFTER `status`',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
