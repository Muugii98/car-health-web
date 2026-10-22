<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/// Хэрэглэгчийн мэдэгдэл (`notifications` хүснэгт): /api/notification/*
/// type: offer | order | payment | system. Мутаци бүр шинэ жагсаалт буцаана.
class NotificationController extends Controller
{
    /// GET /api/notification/list
    function list()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();
        return $this->respond($user->id);
    }

    /// POST /api/notification/read   id
    function read()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $this->query($user->id)->where('id', request('id'))->whereNull('read_at')
            ->update(['read_at' => now()]);
        return $this->respond($user->id);
    }

    /// POST /api/notification/read-all
    function readAll()
    {
        $user = auth()->user();
        if (!$user) return $this->unauthorized();

        $this->query($user->id)->whereNull('read_at')->update(['read_at' => now()]);
        return $this->respond($user->id);
    }

    private function query($userId)
    {
        return DB::table('notifications')->where('user_id', $userId)->whereNull('deleted_at');
    }

    private function respond($userId)
    {
        $items = $this->query($userId)->orderByDesc('id')->limit(100)
            ->select('id', 'type', 'title', 'body', 'ref_type', 'ref_id', 'read_at', 'created_at')->get()
            ->map(function ($n) {
                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'body' => $n->body,
                    'ref_type' => $n->ref_type,
                    'ref_id' => $n->ref_id,
                    'read' => $n->read_at !== null,
                    'created_at' => Carbon::parse($n->created_at)->toIso8601String(),
                ];
            });
        return response()->json(['status' => true, 'data' => $items]);
    }

    private function unauthorized()
    {
        return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
    }
}
