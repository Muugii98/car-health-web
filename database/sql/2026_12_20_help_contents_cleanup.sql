-- Тусламж хуудсыг store шалгалтад бэлдэнэ.
--  1) Хэтэвч цэнэглэх түр хаагдсан тул тэр FAQ-г нууна (status = 0, устгахгүй).
--     Бонусын FAQ хэвээр, зөвхөн «хэтэвчинд» гэсэн үгийг хасна.
--  2) Холбоо барих имэйлийг ажилладаг хаягаар солино (car-health.mn домэйнд имэйл байхгүй).

-- ============ 0. Одоогийн байдал ============
SELECT id, type, audience, title, body, status FROM contents
WHERE deleted_at IS NULL AND type IN ('faq', 'contact') ORDER BY type, sort;

-- ============ 1. Цэнэглэх FAQ-г нуух, бонусын хариултыг засах ============
UPDATE contents SET status = 0
WHERE type = 'faq' AND title = 'Хэтэвчээ хэрхэн цэнэглэх вэ?';

UPDATE contents SET body = 'Захиалга бүрийн 1% бонус оноо болж таны профайлд хуримтлагдана.'
WHERE type = 'faq' AND title = 'Бонус оноо гэж юу вэ?';

-- ============ 2. Имэйл солих ============
UPDATE contents SET body = 'carhealth.mn@gmail.com'
WHERE type = 'contact' AND icon = 'sms' AND deleted_at IS NULL;

-- ============ 3. Шалгах ============
SELECT id, type, audience, title, body, status FROM contents
WHERE deleted_at IS NULL AND type IN ('faq', 'contact') ORDER BY type, sort;

-- ============ Буцаах (хэтэвч нээгдэх үед) ============
-- UPDATE contents SET status = 1 WHERE type = 'faq' AND title = 'Хэтэвчээ хэрхэн цэнэглэх вэ?';
