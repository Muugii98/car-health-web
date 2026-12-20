-- Апп-ын нэрийг «Авто Сэлбэг» → «Car Health» болгоно (Play Store-ийн нэртэй нийцүүлэх).
-- Нууцлалын бодлого (type=3), үйлчилгээний нөхцөл (type=2): апп доторх болон
-- car-health.mn/privacy, /terms хуудсууд энэ хүснэгтээс уншдаг.
-- Хэдэн ч удаа ажиллуулсан аюулгүй.

UPDATE contents
SET title = REPLACE(title, 'Авто Сэлбэг', 'Car Health'),
    body  = REPLACE(body,  'Авто Сэлбэг', 'Car Health')
WHERE type IN ('2', '3')
  AND (title LIKE '%Авто Сэлбэг%' OR body LIKE '%Авто Сэлбэг%');

-- Шалгах: 0 мөр гарвал бүгд солигдсон
SELECT id, type, title FROM contents
WHERE type IN ('2', '3') AND (title LIKE '%Авто Сэлбэг%' OR body LIKE '%Авто Сэлбэг%');
