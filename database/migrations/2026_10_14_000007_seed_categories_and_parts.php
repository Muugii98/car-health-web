<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/// Сэлбэгийн ангилал ба сэлбэгийн жишээ өгөгдөл (апп: "Ангилал" хэсэг).
/// icon нь апп дахь дүрсийн түлхүүр (Iconsax нэр). Давтан ажиллуулахад давхардуулахгүй.
class SeedCategoriesAndParts extends Migration
{
    /// [ангилал, icon, sort, [[сэлбэг, тайлбар, icon, [байрлал], түгээмэл, sort], ...]]
    private function data()
    {
        return [
        ['Тоормос', 'record_circle', 1, [
            ['Тоормосны наклад', 'Урд эсвэл хойд', 'car', ['Урд', 'Хойд'], true, 1],
            ['Тоормосны диск', 'Урд эсвэл хойд', 'record_circle', ['Урд', 'Хойд'], false, 2],
            ['Суппорт', 'Дугуй тус бүрээр', 'setting_4', ['Урд', 'Хойд'], false, 3],
            ['ABS мэдрэгч', 'Дугуй тус бүрээр', 'flash_1', ['Урд', 'Хойд'], false, 4],
            ['Тоормосны шингэн', 'DOT 3 / DOT 4', 'drop', [], false, 5],
        ]],
        ['Хөдөлгүүр', 'setting_2', 2, [
            ['Лаа', '4 ширхэг / иж бүрдэл', 'flash_1', [], false, 1],
            ['Хөдөлгүүрийн опор', 'Урд эсвэл хойд', 'setting_2', ['Урд', 'Хойд'], false, 2],
            ['Тосны насос', 'Тосны даралт', 'setting_4', [], false, 3],
            ['Цагийн ремень', 'Газар хуваарилалтын', 'repeat', [], false, 4],
            ['Толгойн прокладка', 'Хөдөлгүүрийн толгой', 'car', [], false, 5],
        ]],
        ['Дугуй', 'record_circle', 3, [
            ['Зуны дугуй', 'Размераар', 'record_circle', [], false, 1],
            ['Өвлийн дугуй', 'Размераар', 'wind_2', [], false, 2],
            ['Обуд', 'Цутгамал / төмөр', 'record_circle', [], false, 3],
            ['Дугуйн болт', 'Иж бүрдэл', 'setting_4', [], false, 4],
        ]],
        ['Түдгэлзүүр', 'arrow_swap', 4, [
            ['Амортизатор', 'Урд эсвэл хойд', 'arrow_swap', ['Урд', 'Хойд'], false, 1],
            ['Пүрш', 'Урд эсвэл хойд', 'repeat', ['Урд', 'Хойд'], false, 2],
            ['Шаарик', 'Зүүн / баруун', 'record_circle', ['Зүүн', 'Баруун'], false, 3],
            ['Стабилизаторын тулгуур', 'Урд эсвэл хойд', 'setting_2', ['Урд', 'Хойд'], false, 4],
        ]],
        ['Кузов', 'car', 5, [
            ['Бампер', 'Урд эсвэл хойд', 'car', ['Урд', 'Хойд'], false, 1],
            ['Далавч', 'Зүүн / баруун', 'car', ['Зүүн', 'Баруун'], false, 2],
            ['Хаалга', 'Зүүн / баруун', 'car', ['Зүүн', 'Баруун'], false, 3],
            ['Толь', 'Зүүн / баруун', 'car', ['Зүүн', 'Баруун'], true, 4],
        ]],
        ['Салон', 'user_square', 6, [
            ['Суудлын бүрээс', 'Иж бүрдэл', 'user_square', [], false, 1],
            ['Хивс', 'Иж бүрдэл', 'element_3', [], false, 2],
            ['Хаалганы бариул', 'Дотор тал', 'setting_4', ['Зүүн', 'Баруун'], false, 3],
        ]],
        ['Гэрэл', 'lamp_on', 7, [
            ['Урд гэрэл', 'Зүүн / баруун', 'lamp_on', ['Зүүн', 'Баруун'], true, 1],
            ['Хойд гэрэл', 'Зүүн / баруун', 'lamp_on', ['Зүүн', 'Баруун'], false, 2],
            ['Ухрах гэрэл', 'Зүүн / баруун', 'lamp_on', ['Зүүн', 'Баруун'], false, 3],
            ['Дохионы чийдэн', 'Ширхэгээр', 'flash_1', [], false, 4],
        ]],
        ['Цахилгаан', 'flash_1', 8, [
            ['Аккумлятор', 'Багтаамжаар', 'flash_1', [], true, 1],
            ['Генератор', 'Тохирох загвараар', 'flash_1', [], false, 2],
            ['Стартер', 'Тохирох загвараар', 'flash_1', [], false, 3],
            ['Гал хамгаалагч', 'Иж бүрдэл', 'setting_4', [], false, 4],
        ]],
        ['Хурдны хайрцаг', 'setting_4', 9, [
            ['Хайрцгийн тос', 'ATF / CVT', 'drop', [], false, 1],
            ['Хайрцгийн шүүлтүүр', 'Автомат', 'filter', [], false, 2],
            ['Сцеплений иж бүрдэл', 'Механик', 'setting_2', [], false, 3],
        ]],
        ['Хөргөлт', 'wind_2', 10, [
            ['Радиатор', 'Тохирох загвараар', 'wind_2', [], false, 1],
            ['Термостат', 'Ширхэгээр', 'setting_4', [], false, 2],
            ['Усны насос', 'Ширхэгээр', 'setting_2', [], false, 3],
            ['Антифриз', '1л / 4л', 'drop', [], false, 4],
        ]],
        ['Шүүлтүүр', 'filter', 11, [
            ['Тосны шүүлтүүр', 'Хөдөлгүүр', 'filter', [], true, 1],
            ['Агаарын шүүлтүүр', 'Хөдөлгүүр', 'wind_2', [], true, 2],
            ['Салоны шүүлтүүр', 'Агааржуулалт', 'filter', [], false, 3],
            ['Шатахууны шүүлтүүр', 'Бензин / дизель', 'gas_station', [], false, 4],
        ]],
        ['Тос, шингэн', 'drop', 12, [
            ['Хөдөлгүүрийн тос', '0W-20 / 5W-30', 'drop', [], false, 1],
            ['Тоормосны шингэн', 'DOT 3 / DOT 4', 'drop', [], false, 2],
            ['Шил угаагч шингэн', 'Өвөл / зун', 'drop', [], false, 3],
        ]],
        ];
    }

    public function up()
    {
        foreach ($this->data() as [$name, $icon, $sort, $parts]) {
            $categoryId = DB::table('categories')->where('name', $name)->value('id')
                ?: DB::table('categories')->insertGetId(['name' => $name, 'icon' => $icon, 'sort' => $sort]);

            foreach ($parts as [$partName, $hint, $partIcon, $positions, $popular, $partSort]) {
                $exists = DB::table('parts')->where('category_id', $categoryId)->where('name', $partName)->exists();
                if (!$exists) {
                    DB::table('parts')->insert([
                        'category_id' => $categoryId,
                        'name' => $partName,
                        'hint' => $hint,
                        'icon' => $partIcon,
                        'positions' => $positions ? json_encode($positions, JSON_UNESCAPED_UNICODE) : null,
                        'is_popular' => $popular ? 1 : 0,
                        'sort' => $partSort,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        // Өгөгдлийг буцаахгүй (хүсэлтүүд лавлагаа хийж болно).
    }
}
