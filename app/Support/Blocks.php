<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/// Хэрэглэгч хоорондын блок (`user_blocks`).
/// Блок хоёр талдаа үйлчилнэ: A нь B-г блоклосон бол A, B хоёр бие биенийхээ
/// хүсэлт, үнийн саналыг харахгүй, мэдэгдэл авахгүй.
/// Хүснэгт үүсээгүй (SQL ажиллаагүй) үед хоосон жагсаалт буцаана.
class Blocks
{
    /// $userId-тай блокоор холбогдсон бүх хэрэглэгчийн id.
    static function hiddenFor(int $userId): array
    {
        if (!self::ready()) return [];
        $mine = DB::table('user_blocks')->where('user_id', $userId)->pluck('blocked_user_id');
        $theirs = DB::table('user_blocks')->where('blocked_user_id', $userId)->pluck('user_id');
        return $mine->merge($theirs)->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /// Хоёр хэрэглэгчийн аль нэг нь нөгөөгөө блоклосон эсэх.
    static function between(int $a, int $b): bool
    {
        if (!self::ready() || $a === $b) return false;
        return DB::table('user_blocks')
            ->where(function ($q) use ($a, $b) {
                $q->where('user_id', $a)->where('blocked_user_id', $b);
            })
            ->orWhere(function ($q) use ($a, $b) {
                $q->where('user_id', $b)->where('blocked_user_id', $a);
            })
            ->exists();
    }

    static function ready(): bool
    {
        static $ready = null;
        return $ready ??= Schema::hasTable('user_blocks');
    }
}
