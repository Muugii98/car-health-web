<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/// Админ цэсэнд "Захиалга" tab-ийг sub menu-тэй нь нэмнэ (одоо байгаа цэсүүдийг хөндөхгүй, хамгийн доор).
/// Цэсийн схем `vb_schemas`-ийн MENU_ID мөрөнд, харуулах эрх `roles.permissions` (admin = role 4)-д.
/// `children`-ийг resources/assets/admin/components/MenuNav.vue харуулна.
class AdminMenuWithOrdersSubmenu extends Migration
{
    const MENU_ID = 260;
    const ADMIN_ROLE = 4;

    private function group(): array
    {
        $item = fn($n, $title, $url, $icon = null, $children = null) => array_filter([
            'id' => sprintf('a1c0e3f0-%04d-4d5a-9c11-0c0000000%03d', $n, $n),
            'title' => $title, 'icon' => $icon, 'url' => $url, 'link_to' => 'router-link', 'children' => $children,
        ]);

        return $item(2, 'Захиалга', '/orders', 'isax isax-shopping-cart', [
            $item(21, 'Идэвхтэй (санал авч буй)', '/orders/requests'),
            $item(22, 'Захиалга өгөгдсөн', '/orders/placed'),
            $item(23, 'Хүргэгдсэн', '/orders/delivered'),
            $item(24, 'Цуцлагдсан', '/orders/closed'),
        ]);
    }

    public function up()
    {
        $group = $this->group();

        // Цэс: хуучин зүйлс хэвээр, "Захиалга" (давтагдахгүйн тулд эхлээд хасна) хамгийн төгсгөлд
        $row = DB::table('vb_schemas')->where('id', self::MENU_ID)->first();
        $menu = $row ? (json_decode($row->schema, true) ?: []) : [];
        $menu = array_values(array_filter($menu, fn($i) => ($i['id'] ?? null) !== $group['id']));
        $menu[] = $group;
        $schema = json_encode($menu, JSON_UNESCAPED_UNICODE);

        if ($row) {
            DB::table('vb_schemas')->where('id', self::MENU_ID)->update(['schema' => $schema]);
        } else {
            DB::table('vb_schemas')->insert(['id' => self::MENU_ID, 'name' => 'Админ цэс', 'type' => 'menu', 'schema' => $schema]);
        }

        // Эрх: байгаа permissions-ийг хэвээр үлдээж, шинэ зүйлсийг нэмнэ
        $role = DB::table('roles')->where('id', self::ADMIN_ROLE)->first();
        $permissions = ($role && $role->permissions ? json_decode($role->permissions, true) : null) ?: [];
        $permissions += ['menu_id' => self::MENU_ID, 'default_menu' => '#/dashboard', 'extra' => ['userlist' => true]];
        $permissions['permissions'] = $permissions['permissions'] ?? [];

        $collect = function ($items) use (&$collect, &$permissions) {
            foreach ($items as $i) {
                $permissions['permissions'][$i['id']] = [
                    'menu_id' => $i['id'], 'show' => true, 'title' => $i['title'],
                    'c' => true, 'r' => true, 'u' => true, 'd' => true,
                ];
                $collect($i['children'] ?? []);
            }
        };
        $collect([$group]);

        DB::table('roles')->where('id', self::ADMIN_ROLE)->update(['permissions' => json_encode($permissions, JSON_UNESCAPED_UNICODE)]);
    }

    public function down()
    {
        $groupId = $this->group()['id'];
        $row = DB::table('vb_schemas')->where('id', self::MENU_ID)->first();
        if ($row) {
            $menu = array_values(array_filter(json_decode($row->schema, true) ?: [], fn($i) => ($i['id'] ?? null) !== $groupId));
            DB::table('vb_schemas')->where('id', self::MENU_ID)->update(['schema' => json_encode($menu, JSON_UNESCAPED_UNICODE)]);
        }
    }
}
