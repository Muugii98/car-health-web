-- Админ цэс (vb_schemas id=260, roles id=4):
--  * "Дэлгүүрүүд" цэсийг Lambda crud (url 6)-оос Vue /shops хуудас руу шилжүүлнэ (id хэвээр → эрх хэвээр)
--  * "Дансны хүсэлт" (/bank-requests) цэс нэмж, админ эрхэд харагдуулна

-- 0. Шалгах: 'e32fc2d4-512c-5ece-db41-be82410ddc9d', 'crud' гарна
SELECT JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[2].id')) AS id, JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[2].link_to')) AS link_to
FROM vb_schemas WHERE id = 260;

-- 1. Цэс
UPDATE vb_schemas
SET `schema` = JSON_ARRAY_INSERT(
        JSON_SET(`schema`, '$[2].link_to', 'router-link', '$[2].url', '/shops', '$[2].title', 'Дэлгүүрүүд'),
        '$[3]',
        JSON_OBJECT('id', 'a1c0e3f0-0003-4d5a-9c11-0c0000000003', 'link_to', 'router-link', 'url', '/bank-requests',
                    'title', 'Дансны хүсэлт', 'key', NULL, 'icon', 'isax isax-card', 'svg', NULL, 'children', JSON_ARRAY()))
WHERE id = 260
  AND JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[2].id')) = 'e32fc2d4-512c-5ece-db41-be82410ddc9d'
  AND JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[2].link_to')) = 'crud';

-- 2. Админ эрх
UPDATE roles
SET permissions = JSON_MERGE_PATCH(permissions, '{"permissions":{"a1c0e3f0-0003-4d5a-9c11-0c0000000003":{"menu_id":"a1c0e3f0-0003-4d5a-9c11-0c0000000003","show":true,"title":"Дансны хүсэлт","c":true,"r":true,"u":true,"d":true}}}')
WHERE id = 4;

-- 3. Дараа нь шалгах: 'router-link', '/shops', 'Дансны хүсэлт', 'true' гарна
SELECT JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[2].link_to')) AS shops_link, JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[2].url')) AS shops_url,
       JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[3].title')) AS new_item
FROM vb_schemas WHERE id = 260;
SELECT JSON_EXTRACT(permissions, '$.permissions."a1c0e3f0-0003-4d5a-9c11-0c0000000003".show') AS bank_show FROM roles WHERE id = 4;

-- Буцаах:
--   UPDATE vb_schemas SET `schema` = JSON_SET(JSON_REMOVE(`schema`, '$[3]'), '$[2].link_to', 'crud', '$[2].url', 6, '$[2].title', NULL)
--   WHERE id = 260 AND JSON_UNQUOTE(JSON_EXTRACT(`schema`, '$[3].id')) = 'a1c0e3f0-0003-4d5a-9c11-0c0000000003';
--   UPDATE roles SET permissions = JSON_REMOVE(permissions, '$.permissions."a1c0e3f0-0003-4d5a-9c11-0c0000000003"') WHERE id = 4;
