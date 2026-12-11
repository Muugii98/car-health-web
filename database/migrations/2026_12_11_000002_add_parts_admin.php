<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/// Админ дээр зөвхөн `parts` хүснэгтийн crud нэмэх:
/// form/grid схем (583/584 загвараас хуулж, `category_id`-г `categories` хүснэгттэй холбоно),
/// krud мөр, «Машины мэдээлэл» цэсийн дэд зүйл.
/// Зураг дээрх `parts` хүснэгт: id, category_id, name, hint, icon, positions, is_popular, sort, timestamps.
class AddPartsAdmin extends Migration
{
    private function schemaRow($id)
    {
        $row = DB::table('vb_schemas')->where('id', $id)->first();
        return $row ? json_decode($row->schema, true) : null;
    }

    private function field(array $schema, $model)
    {
        foreach ($schema['schema'] as $s) {
            if ($s['model'] === $model) {
                return $s;
            }
        }
        throw new RuntimeException("Template field not found: $model");
    }

    public function up()
    {
        if (DB::table('krud')->where('title', 'Сэлбэгүүд')->exists()) {
            return;
        }

        $form583 = $this->schemaRow(583);
        $form587 = $this->schemaRow(587);
        $grid584 = $this->schemaRow(584);
        $grid588 = $this->schemaRow(588);

        $px = function ($tplSchema, $model) {
            return $this->field($tplSchema, $model);
        };

        $id = $px($form587, 'id');
        $id['hidden'] = true;
        $categoryId = $px($form583, 'make_id');
        $categoryId['model'] = 'category_id';
        $categoryId['title'] = 'category_id';
        $categoryId['label'] = 'Ангилал';
        $categoryId['relation']['table'] = 'categories';
        $categoryId['relation']['key'] = 'id';
        $categoryId['relation']['fields'] = ['name'];
        $categoryId['relation']['sortField'] = 'id';
        $categoryId['isFkey'] = true;

        $name = $px($form583, 'name');
        $name['rules'] = [['type' => 'required', 'msg' => 'Талбарыг бөглөнө үү!']];

        $hint = $name;
        $hint['model'] = 'hint';
        $hint['title'] = 'hint';
        $hint['dbType'] = 'varchar(160)';
        $hint['label'] = 'Тайлбар';
        $hint['rules'] = [];

        $icon = $px($form587, 'icon');
        $icon['dbType'] = 'varchar(60)';

        $positions = $px($form587, 'body');
        $positions['model'] = 'positions';
        $positions['title'] = 'positions';
        $positions['formType'] = 'Text';
        $positions['label'] = 'Байрлал';

        $isPopular = $px($form587, 'status');
        $isPopular['model'] = 'is_popular';
        $isPopular['title'] = 'is_popular';
        $isPopular['label'] = 'Түгээмэл';

        $sort = $px($form587, 'sort');

        $createdAt = $px($form587, 'created_at');
        $createdAt['hidden'] = true;
        $updatedAt = $px($form587, 'updated_at');
        $updatedAt['hidden'] = true;
        $deletedAt = $px($form587, 'deleted_at');
        $deletedAt['hidden'] = true;

        $formFields = [$id, $categoryId, $name, $hint, $icon, $positions, $isPopular, $sort, $createdAt, $updatedAt, $deletedAt];
        $uiFields = [$categoryId, $name, $hint, $icon, $positions, $isPopular, $sort];

        // Зарим загвар талбарт file.isMultiple байхгүй; UI унших үед алдаа гаргахгүйн тулд нэмнэ.
        $normFile = function (&$node) use (&$normFile) {
            if (is_array($node)) {
                if (isset($node['file']) && is_array($node['file']) && !isset($node['file']['isMultiple'])) {
                    $node['file']['isMultiple'] = false;
                }
                foreach ($node as &$v) { $normFile($v); }
            }
        };
        $normFile($formFields);
        $normFile($uiFields);

        $form = $form583;
        $form['formSubName'] = 'Сэлбэгүүд';
        $form['model'] = 'parts';
        $form['schema'] = $formFields;

        $ui = $form583['ui'];
        $inject = null;
        $inject = function (&$node) use ($uiFields, &$inject) {
            if (!is_array($node)) {
                return;
            }
            if (($node['type'] ?? null) === 'col' && isset($node['children'])) {
                $node['children'] = $uiFields;
                return;
            }
            foreach ($node as &$child) {
                $inject($child);
            }
        };
        $inject($ui);
        $form['ui'] = $ui;

        $formId = DB::table('vb_schemas')->insertGetId([
            'name' => 'Сэлбэгүүд',
            'type' => 'form',
            'schema' => json_encode($form, JSON_UNESCAPED_UNICODE),
        ]);

        $gid = $px($grid584, 'id');
        $gid['table'] = 'parts';

        $gCategory = $px($grid584, 'make_id');
        $gCategory['model'] = 'category_id';
        $gCategory['title'] = 'category_id';
        $gCategory['table'] = 'parts';
        $gCategory['label'] = 'Ангилал';
        $gCategory['relation']['table'] = 'categories';
        $gCategory['relation']['key'] = 'id';
        $gCategory['relation']['fields'] = 'name';

        $gName = $px($grid584, 'name');
        $gName['table'] = 'parts';

        $gHint = $gName;
        $gHint['model'] = 'hint';
        $gHint['title'] = 'hint';
        $gHint['dbType'] = 'varchar(160)';
        $gHint['label'] = 'Тайлбар';

        $gIcon = $px($grid588, 'icon');
        $gIcon['table'] = 'parts';
        $gIcon['dbType'] = 'varchar(60)';

        $gPositions = $px($grid588, 'body');
        $gPositions['table'] = 'parts';
        $gPositions['model'] = 'positions';
        $gPositions['title'] = 'positions';
        $gPositions['label'] = 'Байрлал';
        $gPositions['hide'] = false;

        $gPopular = $px($grid588, 'status');
        $gPopular['table'] = 'parts';
        $gPopular['model'] = 'is_popular';
        $gPopular['title'] = 'is_popular';
        $gPopular['label'] = 'Түгээмэл';
        $gPopular['gridType'] = 'Text';

        $gSort = $px($grid588, 'sort');
        $gSort['table'] = 'parts';

        $gCreated = $px($grid584, 'created_at');
        $gCreated['table'] = 'parts';

        $gUpdated = $px($grid584, 'updated_at');
        $gUpdated['table'] = 'parts';
        $gUpdated['hide'] = true;

        $gDeleted = $px($grid584, 'deleted_at');
        $gDeleted['table'] = 'parts';
        $gDeleted['hide'] = true;

        $gridFields = [$gid, $gCategory, $gName, $gHint, $gIcon, $gPositions, $gPopular, $gSort, $gCreated, $gUpdated, $gDeleted];

        $grid = $grid584;
        $grid['model'] = 'parts';
        $grid['mainTable'] = 'parts';
        $grid['schema'] = $gridFields;

        $normFile($gridFields);

        $gridId = DB::table('vb_schemas')->insertGetId([
            'name' => 'Сэлбэгүүд',
            'type' => 'grid',
            'schema' => json_encode($grid, JSON_UNESCAPED_UNICODE),
        ]);

        $krudId = DB::table('krud')->insertGetId([
            'title' => 'Сэлбэгүүд',
            'form' => $formId,
            'grid' => $gridId,
            'template' => 'canvas',
        ]);

        $childId = (string) Str::uuid();

        $menuRow = DB::table('vb_schemas')->where('id', 260)->first();
        $menu = json_decode($menuRow->schema, true);
        $addChild = function (&$items) use ($krudId, $childId, &$addChild) {
            foreach ($items as &$item) {
                if (($item['id'] ?? null) === '5f365010-afbd-810d-5899-e40a13c5ad6a') {
                    $item['children'][] = [
                        'id' => $childId,
                        'link_to' => 'crud',
                        'url' => $krudId,
                        'title' => 'Сэлбэгүүд',
                        'icon' => 'ti-settings',
                        'svg' => null,
                        'children' => [],
                    ];
                    return true;
                }
                if (!empty($item['children']) && $addChild($item['children'])) {
                    return true;
                }
            }
            return false;
        };
        if ($addChild($menu)) {
            DB::table('vb_schemas')->where('id', 260)->update([
                'schema' => json_encode($menu, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Admin role (4)-д шинэ цэсийн зүйлийн эрхийг нэмнэ (page-sub нь permissions[s.id] байхыг шаарддаг).
        $role = DB::table('roles')->where('id', 4)->first();
        if ($role && $role->permissions) {
            $perm = json_decode($role->permissions, true);
            if (is_array($perm) && isset($perm['permissions']) && !isset($perm['permissions'][$childId])) {
                $sample = null;
                foreach ($perm['permissions'] as $v) {
                    if (($v['title'] ?? '') === 'Car makes') { $sample = $v; break; }
                }
                if (!$sample) { $sample = reset($perm['permissions']); }
                $new = $sample;
                $new['menu_id'] = $childId;
                $new['title'] = 'Сэлбэгүүд';
                $new['c'] = true; $new['r'] = true; $new['u'] = true; $new['d'] = true; $new['show'] = true;
                $perm['permissions'][$childId] = $new;
                DB::table('roles')->where('id', 4)->update([
                    'permissions' => json_encode($perm, JSON_UNESCAPED_UNICODE),
                ]);
            }
        }
    }

    public function down()
    {
    }
}
