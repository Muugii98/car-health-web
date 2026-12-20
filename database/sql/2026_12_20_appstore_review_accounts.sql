-- App Store (Apple) шалгагчийн ТУСДАА данснууд. Google Play-ийн 00000001/00000003-аас
-- тусдаа: нэг шалгагч «Бүртгэл устгах»-ыг туршихад нөгөөгийнх нь нэвтрэлт эвдрэхгүй.
--   00000002 — хэрэглэгчийн шалгагч (role 6), нууц үг 1111
--   00000004 — дэлгүүрийн шалгагч  (role 7), нууц үг 1111
-- Дахин ажиллуулахад аюулгүй: устгагдсан бол сэргээж, туршилтын өгөгдлийг анхны байдалд оруулна.
-- 2026_12_20_store_review_accounts.sql (00000003-ийн дэлгүүр, банк) болон
-- 2026_12_20_reports_blocks.sql-ийн ДАРАА ажиллуулна.

-- ============ 0. Одоогийн байдал ============
SELECT id, phone, role, status, deleted_at FROM users WHERE phone IN ('00000002', '00000004');

-- ============ 1. Хоёр данс ============
SET @pw := '$2y$10$ymMWrkxK/Mp4LnFryVP9POweFY9YQ.cEn2uxHR.TbXes.T91lmihS';  -- 1111

INSERT INTO users (login, phone, password, role, first_name, email, register_number, status)
SELECT '00000002', '00000002', @pw, 6, 'Apple шалгагч', '00000002@car-health.mn', 'ch00000002', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE phone = '00000002');

INSERT INTO users (login, phone, password, role, first_name, email, register_number, status)
SELECT '00000004', '00000004', @pw, 7, 'Apple тест дэлгүүр', '00000004@car-health.mn', 'ch00000004', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE phone = '00000004');

UPDATE users SET status = 1, verified_code = NULL, deleted_at = NULL, password = @pw, role = 6
WHERE phone = '00000002';
UPDATE users SET status = 1, verified_code = NULL, deleted_at = NULL, password = @pw, role = 7
WHERE phone = '00000004';

SET @tester_id    := (SELECT id FROM users WHERE phone = '00000002' LIMIT 1);
SET @shop_user_id := (SELECT id FROM users WHERE phone = '00000004' LIMIT 1);

-- ============ 2. Дэлгүүр: банкны дансыг Play-ийн тест дэлгүүрээс (00000003) хуулна ============
SET @src_shop := (SELECT s.id FROM shops s JOIN users u ON u.id = s.user_id
                  WHERE u.phone = '00000003' AND s.deleted_at IS NULL LIMIT 1);

INSERT INTO shops (user_id, name, contact_name, contact_phone, district, address, description, status,
                   bank_name, bank_account, bank_account_name)
SELECT @shop_user_id, 'Apple test shop', 'Apple test shop', '00000004', src.district, src.address,
       'App Store шалгагчийн туршилтын дэлгүүр.', 'active',
       src.bank_name, src.bank_account, src.bank_account_name
FROM shops src
WHERE src.id = @src_shop
  AND NOT EXISTS (SELECT 1 FROM shops WHERE user_id = @shop_user_id AND deleted_at IS NULL);

UPDATE shops SET status = 'active' WHERE user_id = @shop_user_id AND deleted_at IS NULL;

SET @shop_id := (SELECT id FROM shops WHERE user_id = @shop_user_id AND deleted_at IS NULL LIMIT 1);

-- ============ 3. Хэрэглэгчийн машин, 2 хүсэлт, 1 санал ============
INSERT INTO cars (user_id, name, year, frame, engine, is_default)
SELECT @tester_id, 'Toyota Prius 30', '2012', 'ZVW30', '2ZR-FXE 1.8', 1
WHERE @tester_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM cars WHERE user_id = @tester_id AND deleted_at IS NULL);

SET @car_id := (SELECT id FROM cars WHERE user_id = @tester_id AND deleted_at IS NULL
                ORDER BY is_default DESC, id DESC LIMIT 1);

INSERT INTO part_requests (user_id, car_id, title, `condition`, note, status)
SELECT @tester_id, @car_id, 'Урд гэрэл, баруун тал', 'any', 'Шалгагчийн жишээ хүсэлт', 'open'
WHERE @tester_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM part_requests WHERE user_id = @tester_id
                  AND title = 'Урд гэрэл, баруун тал' AND deleted_at IS NULL);
SET @req1 := (SELECT id FROM part_requests WHERE user_id = @tester_id
              AND title = 'Урд гэрэл, баруун тал' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1);

INSERT INTO offers (request_id, shop_id, price, `condition`, warranty, note, status)
SELECT @req1, @shop_id, 185000, 'new', '3 сар', 'Шалгагчийн жишээ санал', 'sent'
WHERE @req1 IS NOT NULL AND @shop_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM offers WHERE request_id = @req1 AND shop_id = @shop_id AND deleted_at IS NULL);

-- (2) санал аваагүй хүсэлт: 00000004-ийн «Ирсэн» табд харагдана
INSERT INTO part_requests (user_id, car_id, title, `condition`, note, status)
SELECT @tester_id, @car_id, 'Тоормосны колодк, урд', 'new', 'Шалгагчийн жишээ хүсэлт', 'open'
WHERE @tester_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM part_requests WHERE user_id = @tester_id
                  AND title = 'Тоормосны колодк, урд' AND deleted_at IS NULL);
SET @req2 := (SELECT id FROM part_requests WHERE user_id = @tester_id
              AND title = 'Тоормосны колодк, урд' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1);

UPDATE offers SET deleted_at = NOW()
WHERE request_id = @req2 AND shop_id = @shop_id AND deleted_at IS NULL;
UPDATE part_requests SET status = 'open' WHERE id IN (@req1, @req2);

-- Блок туршсан бол арилгана
DELETE FROM user_blocks
WHERE (user_id = @tester_id AND blocked_user_id = @shop_user_id)
   OR (user_id = @shop_user_id AND blocked_user_id = @tester_id);

-- ============ 4. Шалгах ============
SELECT id, phone, role, status, deleted_at FROM users WHERE phone IN ('00000002', '00000004');
SELECT id, name, status, bank_name, bank_account, bank_account_name FROM shops WHERE id = @shop_id;
SELECT r.id AS request_id, r.title, r.status, c.name AS car, o.id AS offer_id, o.price
FROM part_requests r
LEFT JOIN cars c ON c.id = r.car_id
LEFT JOIN offers o ON o.request_id = r.id AND o.deleted_at IS NULL
WHERE r.user_id = @tester_id AND r.deleted_at IS NULL
ORDER BY r.id;
