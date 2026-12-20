<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/// Хэрэглэгчийн контентод гомдол мэдээлэх, блоклох: /api/report/*
/// (Google Play UGC бодлого, App Store 1.2). Гомдол `content_reports`-д,
/// блок `user_blocks`-д хадгалагдана (database/sql/2026_12_20_reports_blocks.sql).
class ReportController extends Controller
{
    const REASONS = ['spam', 'offensive', 'fraud', 'other'];

    /// POST /api/report/create
    /// target_type(offer|request), target_id, reason(spam|offensive|fraud|other), [note], [block=1]
    ///  offer   — хэрэглэгч өөрийн хүсэлтэд ирсэн үнийн саналыг мэдээлнэ (эзэн нь дэлгүүр).
    ///  request — дэлгүүр/засварын газар хэрэглэгчийн хүсэлтийг мэдээлнэ.
    /// block=1 бол контентын эзнийг блоклоно: цаашид бие биенийхээ контентыг харахгүй.
    function create()
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['status' => false, 'msg' => 'Нэвтрэх шаардлагатай'], 401);
        }
        if (!Schema::hasTable('content_reports')) {
            return response()->json(['status' => false, 'msg' => 'Гомдол хүлээн авах систем бэлэн биш байна. Түр хүлээнэ үү']);
        }

        $validator = Validator::make(request()->all(), [
            'target_type' => 'required|in:offer,request',
            'target_id' => 'required|integer',
            'reason' => 'required|in:' . implode(',', self::REASONS),
            'note' => 'nullable|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'msg' => $validator->errors()->first()]);
        }

        $type = request('target_type');
        $targetId = (int) request('target_id');
        $ownerId = $this->ownerOf($type, $targetId, (int) $user->id);
        if ($ownerId === null) {
            return response()->json(['status' => false, 'msg' => 'Мэдээлэх контент олдсонгүй']);
        }
        if ($ownerId === (int) $user->id) {
            return response()->json(['status' => false, 'msg' => 'Өөрийн контентыг мэдээлэх боломжгүй']);
        }

        $exists = DB::table('content_reports')
            ->where('reporter_id', $user->id)->where('target_type', $type)->where('target_id', $targetId)
            ->exists();
        if (!$exists) {
            DB::table('content_reports')->insert([
                'reporter_id' => $user->id,
                'target_type' => $type,
                'target_id' => $targetId,
                'target_user_id' => $ownerId ?: null,
                'reason' => request('reason'),
                'note' => trim((string) request('note')) ?: null,
                'status' => 0,
            ]);
        }

        $blocked = false;
        if (filter_var(request('block'), FILTER_VALIDATE_BOOLEAN) && $ownerId && Schema::hasTable('user_blocks')) {
            DB::table('user_blocks')->insertOrIgnore([
                'user_id' => $user->id,
                'blocked_user_id' => $ownerId,
            ]);
            $blocked = true;
        }

        return response()->json([
            'status' => true,
            'msg' => $blocked
                ? 'Гомдлыг хүлээн авлаа. Энэ хэрэглэгчийн контент танд цаашид харагдахгүй.'
                : 'Гомдлыг хүлээн авлаа. Бид 24 цагийн дотор шалгана.',
            'data' => ['blocked' => $blocked],
        ]);
    }

    /// Контентын эзний user id. Хэрэглэгч тухайн контентыг харах эрхгүй бол null.
    private function ownerOf(string $type, int $id, int $viewerId): ?int
    {
        if ($type === 'offer') {
            // Зөвхөн өөрийн хүсэлтэд ирсэн саналыг мэдээлнэ.
            $row = DB::table('offers as f')
                ->join('part_requests as r', 'r.id', '=', 'f.request_id')
                ->join('shops as s', 's.id', '=', 'f.shop_id')
                ->where('f.id', $id)->whereNull('f.deleted_at')
                ->where('r.user_id', $viewerId)
                ->select('s.user_id')->first();
            return $row ? (int) $row->user_id : null;
        }

        // request: бизнесийн данс нээлттэй хүсэлтийг харж мэдээлнэ.
        $row = DB::table('part_requests')->where('id', $id)->whereNull('deleted_at')
            ->select('user_id')->first();
        return $row ? (int) $row->user_id : null;
    }
}
