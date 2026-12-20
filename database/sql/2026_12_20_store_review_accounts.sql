-- App Store / Google Play шалгагчийн данснуудыг бэлдэнэ.
--   00000001 — хэрэглэгчийн шалгагч (role 6), нууц үг 1111
--   00000003 — дэлгүүрийн шалгагч  (role 7), нууц үг 1111
-- Дахин ажиллуулахад аюулгүй: байгаа мөрийг шинэчилнэ, байхгүйг нь үүсгэнэ.
-- Шалгагч «Бүртгэл устгах»-ыг туршсаны дараа дараагийн илгээлтийн өмнө дахин ажиллуулна.

-- ============ 0. Одоогийн байдал (эхлээд үүнийг харна) ============
SELECT id, phone, role, status, deleted_at FROM users WHERE phone IN ('00000001', '00000003');
SELECT s.id, s.user_id, s.name, s.status, s.bank_name, s.bank_account, s.bank_account_name, s.deleted_at
FROM shops s JOIN users u ON u.id = s.user_id WHERE u.phone = '00000003';

-- ============ 1. Хоёр дансыг үүсгэх / идэвхжүүлэх ============
-- Нууц үг: 1111 (bcrypt).
SET @pw := '$2y$10$ymMWrkxK/Mp4LnFryVP9POweFY9YQ.cEn2uxHR.TbXes.T91lmihS';

INSERT INTO users (login, phone, password, role, first_name, email, register_number, status)
SELECT '00000001', '00000001', @pw, 6, 'Шалгагч', '00000001@car-health.mn', 'ch00000001', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE phone = '00000001');

INSERT INTO users (login, phone, password, role, first_name, email, register_number, status)
SELECT '00000003', '00000003', @pw, 7, 'Тест дэлгүүр', '00000003@car-health.mn', 'ch00000003', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE phone = '00000003');

-- Устгагдсан (deleted_at) эсвэл баталгаажаагүй (status 0) байвал сэргээнэ.
UPDATE users SET status = 1, verified_code = NULL, deleted_at = NULL, password = @pw, role = 6
WHERE phone = '00000001';
UPDATE users SET status = 1, verified_code = NULL, deleted_at = NULL, password = @pw, role = 7
WHERE phone = '00000003';

SET @tester_id := (SELECT id FROM users WHERE phone = '00000001' LIMIT 1);
SET @shop_user_id := (SELECT id FROM users WHERE phone = '00000003' LIMIT 1);

-- ============ 2. Дэлгүүрийн мөр + банкны данс ============
INSERT INTO shops (user_id, name, contact_name, contact_phone, district, address, description, status)
SELECT @shop_user_id, 'Тест дэлгүүр', 'Тест дэлгүүр', '00000003', 'Сүхбаатар', 'Улаанбаатар',
       'App Store / Google Play шалгагчийн туршилтын дэлгүүр.', 'active'
WHERE NOT EXISTS (SELECT 1 FROM shops WHERE user_id = @shop_user_id AND deleted_at IS NULL);

-- !!! Доорх 3 утгыг КОМПАНИЙН ӨӨРИЙН дансаар солино (зохиомол дугаар бүү бич):
-- энэ дэлгүүр жинхэнэ хэрэглэгчийн хүсэлтэд санал илгээж болзошгүй.
UPDATE shops SET
    status = 'active',
    bank_name = 'ХААН БАНК',
    bank_account = 'ДАНСНЫ_ДУГААР',
    bank_account_name = 'ДАНС ЭЗЭМШИГЧИЙН НЭР'
WHERE user_id = @shop_user_id AND deleted_at IS NULL;

SET @shop_id := (SELECT id FROM shops WHERE user_id = @shop_user_id AND deleted_at IS NULL LIMIT 1);

-- ============ 3. Шалгагчид бэлэн хүсэлт + санал ============
-- Хэрэглэгчийн шалгагчид нээлттэй хүсэлт байхгүй бол нэгийг үүсгэнэ.
INSERT INTO part_requests (user_id, title, position, `condition`, note, location, status)
SELECT @tester_id, 'Урд гэрэл, баруун тал', 'Урд', 'any', 'Шалгагчийн жишээ хүсэлт', 'Улаанбаатар', 'open'
WHERE NOT EXISTS (SELECT 1 FROM part_requests WHERE user_id = @tester_id AND status = 'open' AND deleted_at IS NULL);

SET @req_id := (SELECT id FROM part_requests
                WHERE user_id = @tester_id AND status = 'open' AND deleted_at IS NULL
                ORDER BY id DESC LIMIT 1);

-- Тест дэлгүүрээс тэр хүсэлтэд санал (request_id + shop_id давхардахгүй).
INSERT INTO offers (request_id, shop_id, price, `condition`, warranty, note, status)
SELECT @req_id, @shop_id, 185000, 'new', '3 сар', 'Шалгагчийн жишээ санал', 'sent'
WHERE @req_id IS NOT NULL AND @shop_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM offers WHERE request_id = @req_id AND shop_id = @shop_id);

-- ============ 4. Шалгах ============
SELECT id, phone, role, status, deleted_at FROM users WHERE phone IN ('00000001', '00000003');
SELECT id, name, status, bank_name, bank_account, bank_account_name FROM shops WHERE id = @shop_id;
SELECT r.id AS request_id, r.title, r.status, o.id AS offer_id, o.price, o.status AS offer_status
FROM part_requests r LEFT JOIN offers o ON o.request_id = r.id
WHERE r.user_id = @tester_id AND r.deleted_at IS NULL;

-- ============ Буцаах (хэрэгтэй бол) ============
-- DELETE FROM offers WHERE note = 'Шалгагчийн жишээ санал';
-- DELETE FROM part_requests WHERE note = 'Шалгагчийн жишээ хүсэлт';
