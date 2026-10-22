<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/// Машины каталогийн жишээ өгөгдөл: үйлдвэрлэгч → загвар → үе (апп: "Машин нэмэх").
/// Давтан ажиллуулахад давхардуулахгүй (нэрээр шалгана).
class SeedCarCatalog extends Migration
{
    /// [үеийн нэр, рам, эхлэх он, дуусах он, хөдөлгүүр, түлш]
    private function catalog()
    {
        return [
        'Toyota' => [
            'Prius' => [
                ['Prius 20', 'NHW20', 2003, 2009, '1NZ-FXE', 'Гибрид'],
                ['Prius 30', 'ZVW30', 2009, 2015, '2ZR-FXE', 'Гибрид'],
                ['Prius α', 'ZVW40 / ZVW41', 2011, 2021, '2ZR-FXE', 'Гибрид'],
                ['Prius 50', 'ZVW50', 2015, 2022, '2ZR-FXE', 'Гибрид'],
            ],
            'Land Cruiser' => [
                ['Land Cruiser 100', 'UZJ100', 1998, 2007, '2UZ-FE', 'Бензин'],
                ['Land Cruiser 200', 'URJ202', 2007, 2021, '1UR-FE', 'Бензин'],
            ],
            'Corolla' => [
                ['Corolla E140', 'ZRE142', 2006, 2013, '1ZR-FE', 'Бензин'],
                ['Corolla E170', 'ZRE172', 2013, 2019, '2ZR-FAE', 'Бензин'],
            ],
            'Aqua' => [
                ['Aqua NHP10', 'NHP10', 2011, 2021, '1NZ-FXE', 'Гибрид'],
            ],
        ],
        'Honda' => [
            'Fit' => [
                ['Fit GE', 'GE6 / GE8', 2007, 2013, 'L13A', 'Бензин'],
                ['Fit GK', 'GK3 / GK5', 2013, 2020, 'L13B', 'Бензин'],
            ],
            'CR-V' => [
                ['CR-V RE', 'RE3 / RE4', 2006, 2012, 'K24A', 'Бензин'],
                ['CR-V RM', 'RM1 / RM4', 2011, 2016, 'R20A', 'Бензин'],
            ],
        ],
        'Hyundai' => [
            'Sonata' => [
                ['Sonata YF', 'YF', 2009, 2014, 'G4KD', 'Бензин'],
                ['Sonata LF', 'LF', 2014, 2019, 'G4NA', 'Бензин'],
            ],
            'Tucson' => [
                ['Tucson TL', 'TL', 2015, 2020, 'G4FJ', 'Бензин'],
            ],
        ],
        'Nissan' => [
            'X-Trail' => [
                ['X-Trail T31', 'T31', 2007, 2013, 'MR20DE', 'Бензин'],
                ['X-Trail T32', 'T32', 2013, 2021, 'MR20DD', 'Бензин'],
            ],
            'Note' => [
                ['Note E12', 'E12', 2012, 2020, 'HR12DE', 'Бензин'],
            ],
        ],
        'Lexus' => [
            'RX' => [
                ['RX 350 AL10', 'GGL15 / GGL10', 2009, 2015, '2GR-FE', 'Бензин'],
                ['RX 350 AL20', 'GGL25', 2015, 2022, '2GR-FKS', 'Бензин'],
            ],
        ],
        'Subaru' => [
            'Forester' => [
                ['Forester SH', 'SH5', 2007, 2012, 'EJ20', 'Бензин'],
                ['Forester SJ', 'SJ5', 2012, 2018, 'FB20', 'Бензин'],
            ],
            'Impreza' => [
                ['Impreza GP', 'GP7', 2011, 2016, 'FB20', 'Бензин'],
            ],
        ],
        ];
    }

    public function up()
    {
        foreach ($this->catalog() as $makeName => $models) {
            $makeId = DB::table('car_makes')->where('name', $makeName)->value('id')
                ?: DB::table('car_makes')->insertGetId(['name' => $makeName]);
            foreach ($models as $modelName => $generations) {
                $modelId = DB::table('car_models')->where('make_id', $makeId)->where('name', $modelName)->value('id')
                    ?: DB::table('car_models')->insertGetId(['make_id' => $makeId, 'name' => $modelName]);
                foreach ($generations as [$name, $frames, $start, $end, $engine, $fuel]) {
                    $exists = DB::table('car_generations')->where('model_id', $modelId)->where('name', $name)->exists();
                    if (!$exists) {
                        DB::table('car_generations')->insert([
                            'model_id' => $modelId,
                            'name' => $name,
                            'frames' => $frames,
                            'year_start' => $start,
                            'year_end' => $end,
                            'engine' => $engine ?: null,
                            'fuel_type' => $fuel,
                        ]);
                    }
                }
            }
        }
    }

    public function down()
    {
        // Каталогийн өгөгдлийг буцаахгүй (машинууд лавлагаа хийж болно).
    }
}
