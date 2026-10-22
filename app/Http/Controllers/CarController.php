<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/// Хэрэглэгчийн гараж (машинууд): /api/car/*  (`cars` хүснэгт, soft delete).
/// `is_default` = апп дээрх "идэвхтэй" машин. Мутаци бүр шинэ жагсаалт буцаана.
class CarController extends Controller
{
    /// GET /api/car/catalog   үйлдвэрлэгч → загвар → үе (нэвтрэлт шаардахгүй)
    function catalog()
    {
        $generations = DB::table('car_generations')->whereNull('deleted_at')->orderBy('year_start')
            ->get()->groupBy('model_id');
        $models = DB::table('car_models')->whereNull('deleted_at')->orderBy('id')
            ->get()->groupBy('make_id');

        $data = DB::table('car_makes')->whereNull('deleted_at')->orderBy('id')->get()
            ->map(function ($make) use ($models, $generations) {
                return [
                    'id' => $make->id,
                    'name' => $make->name,
                    'models' => ($models[$make->id] ?? collect())->map(function ($model) use ($generations) {
                        return [
                            'id' => $model->id,
                            'name' => $model->name,
                            'generations' => ($generations[$model->id] ?? collect())->map(function ($g) {
                                return [
                                    'id' => $g->id,
                                    'name' => $g->name,
                                    'frames' => array_values(array_filter(array_map('trim', explode('/', (string) $g->frames)))),
                                    'year_start' => (int) $g->year_start,
                                    'year_end' => (int) $g->year_end,
                                    'engine' => $g->engine,
                                    'fuel_type' => $g->fuel_type,
                                ];
                            })->values(),
                        ];
                    })->values(),
                ];
            })->values();

        return response()->json(['status' => true, 'data' => $data]);
    }

    /// GET /api/car/list
    function list()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        return $this->respond($user->id);
    }

    /// POST /api/car/save   name, year, [frame, engine, vin, generation_id]   (шинэ машин идэвхтэй болно)
    function save()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $validator = Validator::make(request()->all(), [
            'name' => 'required|max:120',
            'year' => 'required|max:10',
            'frame' => 'nullable|max:80',
            'engine' => 'nullable|max:80',
            'vin' => 'nullable|max:40',
            'generation_id' => 'nullable|exists:car_generations,id',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Машины мэдээллийг зөв бөглөнө үү',
            ]);
        }

        DB::transaction(function () use ($user) {
            $this->query($user->id)->update(['is_default' => 0]);
            DB::table('cars')->insert([
                'user_id' => $user->id,
                'generation_id' => request('generation_id') ?: null,
                'name' => trim(request('name')),
                'year' => trim(request('year')),
                'frame' => trim((string) request('frame')) ?: null,
                'engine' => trim((string) request('engine')) ?: null,
                'vin' => trim((string) request('vin')) ?: null,
                'is_default' => 1,
            ]);
        });
        return $this->respond($user->id, 'Машин нэмэгдлээ');
    }

    /// POST /api/car/default   id   (идэвхтэй машин сонгох)
    function setDefault()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $car = $this->query($user->id)->where('id', request('id'))->first();
        if (!$car) {
            return response()->json(['status' => false, 'msg' => 'Машин олдсонгүй']);
        }
        DB::transaction(function () use ($user, $car) {
            $this->query($user->id)->update(['is_default' => 0]);
            DB::table('cars')->where('id', $car->id)->update(['is_default' => 1]);
        });
        return $this->respond($user->id);
    }

    /// POST /api/car/delete   id   (идэвхтэй машин уствал үлдсэнээс нэгийг идэвхтэй болгоно)
    function delete()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $car = $this->query($user->id)->where('id', request('id'))->first();
        if (!$car) {
            return response()->json(['status' => false, 'msg' => 'Машин олдсонгүй']);
        }
        DB::transaction(function () use ($user, $car) {
            DB::table('cars')->where('id', $car->id)
                ->update(['deleted_at' => now(), 'is_default' => 0]);
            if ($car->is_default) {
                $next = $this->query($user->id)->orderByDesc('id')->first();
                if ($next) {
                    DB::table('cars')->where('id', $next->id)->update(['is_default' => 1]);
                }
            }
        });
        return $this->respond($user->id, 'Машин устгагдлаа');
    }

    private function query($userId)
    {
        return DB::table('cars')->where('user_id', $userId)->whereNull('deleted_at');
    }

    private function respond($userId, $msg = null)
    {
        $items = $this->query($userId)->orderBy('id')
            ->select('id', 'name', 'year', 'frame', 'engine', 'vin', 'is_default')->get()
            ->map(function ($c) {
                $c->is_default = (bool) $c->is_default;
                return $c;
            });
        return response()->json(['status' => true, 'msg' => $msg, 'data' => $items]);
    }

    private function unauthorized()
    {
        return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
    }
}
