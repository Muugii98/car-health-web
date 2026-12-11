<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/// Lambda-ийн «Хандах эрх удирдах» хуудас (`/lambda/puzzle#/role`) цэсийн зүйл бүрд
/// `children` массив байна гэж үздэг (`role-index` chunk: `t.children.length`).
/// Манай migration-ууд `children`-гүй зүйл бичсэн (array_filter нь null утгыг хасдаг)
/// тул хуудас дээр цэсийн мод хоосон гардаг. Энэ migration бүх цэсийн схемд
/// `children: []` нэмж, модыг дахин харагдуулна.
class NormalizeMenuChildren extends Migration
{
    public function up()
    {
        $fix = function (array $items) use (&$fix): array {
            foreach ($items as $i => $item) {
                if (!is_array($item)) {
                    unset($items[$i]);
                    continue;
                }
                $children = (isset($item['children']) && is_array($item['children']))
                    ? $fix($item['children'])
                    : [];
                $items[$i]['children'] = $children;
            }

            return array_values($items);
        };

        $rows = DB::table('vb_schemas')->where('type', 'menu')->get();
        foreach ($rows as $row) {
            $schema = json_decode($row->schema, true);
            if (!is_array($schema)) {
                continue;
            }
            DB::table('vb_schemas')->where('id', $row->id)->update([
                'schema' => json_encode($fix($schema), JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function down()
    {
        // Буцаах шаардлагагүй: `children: []` нь хор хөнөөлгүй.
    }
}
