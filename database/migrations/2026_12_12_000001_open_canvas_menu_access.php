<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/// «Админ цэс» (vb_schemas id 260) дотор хоёр «Маяг, хүснэгт» (krud) зүйл
/// (krud 7 = Car makes, krud 8 = Үйлчилгээний нөхцөл) гарчиггүй (title: null)
/// байсан тул хажуугийн цэсэнд хоосон мөр гарч, ролийн хандах эрхэд
/// огт ороогүй байв. Энэ migration:
///   1) цэсийн зүйлд krud-ийн нэрийг гарчиг болгож бичнэ;
///   2) тухайн цэсийг ашигладаг ролийн (menu_id = 260) хандах эрхэд
///      эдгээр зүйлийг show/c/r/u/d = true-ээр нэмнэ.
class OpenCanvasMenuAccess extends Migration
{
    const MENU_SCHEMA_ID = 260;
    const KRUD_IDS = [7, 8];

    public function up()
    {
        $row = DB::table('vb_schemas')->where('id', self::MENU_SCHEMA_ID)->where('type', 'menu')->first();
        if (!$row) {
            return;
        }

        $krudNames = DB::table('krud')->whereIn('id', self::KRUD_IDS)->pluck('title', 'id');

        $items = json_decode($row->schema, true) ?: [];
        $fix = function (array $items) use (&$fix, $krudNames): array {
            foreach ($items as $i => $item) {
                if (!is_array($item)) {
                    unset($items[$i]);
                    continue;
                }
                $isCrud = ($item['link_to'] ?? null) === 'crud';
                $krudId = $isCrud ? (int) ($item['url'] ?? 0) : 0;
                if ($krudId && in_array($krudId, self::KRUD_IDS, true) && empty($item['title'])) {
                    $items[$i]['title'] = $krudNames[$krudId] ?? null;
                }
                $items[$i]['children'] = isset($item['children']) && is_array($item['children'])
                    ? $fix($item['children'])
                    : [];
            }

            return array_values($items);
        };
        $items = $fix($items);

        DB::table('vb_schemas')->where('id', self::MENU_SCHEMA_ID)->update([
            'schema' => json_encode($items, JSON_UNESCAPED_UNICODE),
        ]);

        // Хандах эрх: цэсийн зүйл бүрд permission бичлэг байх ёстой
        foreach ($this->targetItems($items) as $item) {
            foreach (DB::table('roles')->get() as $role) {
                $data = json_decode($role->permissions ?? 'null', true);
                if (!is_array($data) || (int) ($data['menu_id'] ?? 0) !== self::MENU_SCHEMA_ID) {
                    continue;
                }
                $perms = $data['permissions'] ?? [];
                if (isset($perms[$item['id']])) {
                    continue;
                }
                $perms[$item['id']] = [
                    'menu_id' => $item['id'],
                    'c' => true,
                    'r' => true,
                    'u' => true,
                    'd' => true,
                    'show' => true,
                    'title' => $item['title'],
                    'gridEditConditionSQL' => null,
                    'gridDeleteConditionSQL' => null,
                    'gridDeleteConditionJS' => null,
                    'gridEditConditionJS' => null,
                ];
                $data['permissions'] = $perms;
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode($data, JSON_UNESCAPED_UNICODE),
                ]);
            }
        }
    }

    /// Цэсийн модоос krud 7, 8 руу заасан зүйлсийг олно
    private function targetItems(array $items): array
    {
        $found = [];
        foreach ($items as $item) {
            if (($item['link_to'] ?? null) === 'crud' && in_array((int) ($item['url'] ?? 0), self::KRUD_IDS, true)) {
                $found[] = ['id' => $item['id'], 'title' => $item['title'] ?? null];
            }
            if (!empty($item['children'])) {
                $found = array_merge($found, $this->targetItems($item['children']));
            }
        }

        return $found;
    }

    public function down()
    {
        // Буцаах шаардлагагүй: гарчиг, эрх нь хор хөнөөлгүй.
    }
}
