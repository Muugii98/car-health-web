<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/// Хэрэглэгчийн хүргэлтийн хаяг: /api/address/*  (`addresses` хүснэгт, soft delete).
/// Бүх endpoint нь Bearer token-оор хэрэглэгчийг таниулна; мутаци бүр шинэ жагсаалт буцаана.
class AddressController extends Controller
{
    /// GET /api/address/list
    function list()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        return $this->respond($user->id);
    }

    /// POST /api/address/save   title, detail, lat, lng   (анхных нь автоматаар үндсэн болно)
    function save()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $validator = Validator::make(request()->all(), [
            'title' => 'required|max:100',
            'detail' => 'required|max:255',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validator->errors(),
                'msg' => 'Нэр болон байршлаа оруулна уу',
            ]);
        }

        $hasAny = $this->query($user->id)->exists();
        DB::table('addresses')->insert([
            'user_id' => $user->id,
            'title' => trim(request('title')),
            'detail' => trim(request('detail')),
            'lat' => request('lat'),
            'lng' => request('lng'),
            'is_default' => $hasAny ? 0 : 1,
        ]);
        return $this->respond($user->id, 'Хаяг нэмэгдлээ');
    }

    /// POST /api/address/default   id
    function setDefault()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $address = $this->query($user->id)->where('id', request('id'))->first();
        if (!$address) {
            return response()->json(['status' => false, 'msg' => 'Хаяг олдсонгүй']);
        }
        DB::transaction(function () use ($user, $address) {
            $this->query($user->id)->update(['is_default' => 0]);
            DB::table('addresses')->where('id', $address->id)->update(['is_default' => 1]);
        });
        return $this->respond($user->id);
    }

    /// POST /api/address/delete   id   (үндсэн хаяг уствал үлдсэнээс нэгийг үндсэн болгоно)
    function delete()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $address = $this->query($user->id)->where('id', request('id'))->first();
        if (!$address) {
            return response()->json(['status' => false, 'msg' => 'Хаяг олдсонгүй']);
        }
        DB::transaction(function () use ($user, $address) {
            DB::table('addresses')->where('id', $address->id)
                ->update(['deleted_at' => now(), 'is_default' => 0]);
            if ($address->is_default) {
                $next = $this->query($user->id)->orderBy('id')->first();
                if ($next) {
                    DB::table('addresses')->where('id', $next->id)->update(['is_default' => 1]);
                }
            }
        });
        return $this->respond($user->id, 'Хаяг устгагдлаа');
    }

    private function query($userId)
    {
        return DB::table('addresses')->where('user_id', $userId)->whereNull('deleted_at');
    }

    private function respond($userId, $msg = null)
    {
        $items = $this->query($userId)->orderBy('id')
            ->select('id', 'title', 'detail', 'lat', 'lng', 'is_default')->get()
            ->map(function ($a) {
                $a->is_default = (bool) $a->is_default;
                $a->lat = $a->lat === null ? null : (float) $a->lat;
                $a->lng = $a->lng === null ? null : (float) $a->lng;
                return $a;
            });
        return response()->json(['status' => true, 'msg' => $msg, 'data' => $items]);
    }

    private function unauthorized()
    {
        return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
    }
}
