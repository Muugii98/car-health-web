-- Шалгагчийн данснуудад (00000001 хэрэглэгч, 00000003 дэлгүүр) харагдах туршилтын өгөгдөл.
-- 2026_12_20_store_review_accounts.sql-ийн ДАРАА, 2026_12_20_reports_blocks.sql-ийн ДАРАА ажиллуулна.
-- Дахин ажиллуулахад аюулгүй (байгаа бол давхардуулахгүй). Илгээлт бүрийн өмнө дахин ажиллуулж болно.
--
-- Үр дүн:
--  00000001 → «Машин» хэсэгт 1 машин, «Хүсэлт» хэсэгт 2 нээлттэй хүсэлт:
--             (1) «Урд гэрэл…» — тест дэлгүүрээс ирсэн 1 санал (сонгох, мэдээлэх туршина)
--             (2) «Тоормосны колодк…» — санал аваагүй
--  00000003 → «Ирсэн» табд (2) хүсэлт харагдана (санал илгээх туршина),
--             «Илгээсэн» табд (1) хүсэлтэд илгээсэн санал.

SET @tester_id    := (SELECT id FROM users WHERE phone = '00000001' AND deleted_at IS NULL LIMIT 1);
SET @shop_user_id := (SELECT id FROM users WHERE phone = '00000003' AND deleted_at IS NULL LIMIT 1);
SET @shop_id      := (SELECT id FROM shops WHERE user_id = @shop_user_id AND deleted_at IS NULL LIMIT 1);

-- 0. Шалгах: гурвуулаа NULL биш байх ёстой (NULL бол эхлээд store_review_accounts.sql-ийг ажиллуул)
SELECT @tester_id AS tester_id, @shop_user_id AS shop_user_id, @shop_id AS shop_id;

-- 1. Хэрэглэгчийн машин
INSERT INTO cars (user_id, name, year, frame, engine, is_default)
SELECT @tester_id, 'Toyota Prius 30', '2012', 'ZVW30', '2ZR-FXE 1.8', 1
WHERE @tester_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM cars WHERE user_id = @tester_id AND deleted_at IS NULL);

SET @car_id := (SELECT id FROM cars WHERE user_id = @tester_id AND deleted_at IS NULL
                ORDER BY is_default DESC, id DESC LIMIT 1);

-- Машингүй үүссэн хуучин жишээ хүсэлтийг машинтай болгоно.
UPDATE part_requests SET car_id = @car_id
WHERE user_id = @tester_id AND car_id IS NULL AND deleted_at IS NULL AND @car_id IS NOT NULL;

-- 2. Хүсэлт (1): санал ирсэн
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

-- 3. Хүсэлт (2): санал аваагүй — дэлгүүрийн шалгагчийн «Ирсэн» табд харагдана
INSERT INTO part_requests (user_id, car_id, title, `condition`, note, status)
SELECT @tester_id, @car_id, 'Тоормосны колодк, урд', 'new', 'Шалгагчийн жишээ хүсэлт', 'open'
WHERE @tester_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM part_requests WHERE user_id = @tester_id
                  AND title = 'Тоормосны колодк, урд' AND deleted_at IS NULL);

SET @req2 := (SELECT id FROM part_requests WHERE user_id = @tester_id
              AND title = 'Тоормосны колодк, урд' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1);

-- Өмнөх шалгалтад дэлгүүр (2)-т санал илгээсэн бол түүнийг устгаж, «Ирсэн» табд буцаана.
UPDATE offers SET deleted_at = NOW()
WHERE request_id = @req2 AND shop_id = @shop_id AND deleted_at IS NULL;

-- Шалгагч хүсэлтээ хаасан/цуцалсан бол дахин нээнэ.
UPDATE part_requests SET status = 'open' WHERE id IN (@req1, @req2);

-- 4. Шалгагчид «блоклох»-ыг туршсан бол хоёр тест дансны хоорондох блокийг арилгана.
DELETE FROM user_blocks
WHERE (user_id = @tester_id AND blocked_user_id = @shop_user_id)
   OR (user_id = @shop_user_id AND blocked_user_id = @tester_id);

-- 5. Шалгах
SELECT r.id AS request_id, r.title, r.status, c.name AS car, o.id AS offer_id, o.price
FROM part_requests r
LEFT JOIN cars c ON c.id = r.car_id
LEFT JOIN offers o ON o.request_id = r.id AND o.deleted_at IS NULL
WHERE r.user_id = @tester_id AND r.deleted_at IS NULL
ORDER BY r.id;
