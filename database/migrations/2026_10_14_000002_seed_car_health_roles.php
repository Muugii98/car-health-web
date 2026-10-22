<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/// Мобайл аппын эрх: 2 = хэрэглэгч, 3 = дэлгүүр (1 = super-admin нь lambda seeder-ээс).
class SeedCarHealthRoles extends Migration
{
    public function up()
    {
        foreach ([[2, 'user', 'Хэрэглэгч'], [3, 'shop', 'Дэлгүүр']] as [$id, $name, $display]) {
            if (!DB::table('roles')->where('id', $id)->orWhere('name', $name)->exists()) {
                DB::table('roles')->insert(['id' => $id, 'name' => $name, 'display_name' => $display]);
            }
        }
    }

    public function down()
    {
        DB::table('roles')->whereIn('id', [2, 3])->whereIn('name', ['user', 'shop'])->delete();
    }
}
