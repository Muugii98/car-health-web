<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/// Апп-д харагдах агуулга (`contents` хүснэгт): /api/content/*
class ContentController extends Controller
{
    /// GET /api/content/help?audience=user|shop
    /// Хариу: {status, data:{faq:[{id,title,body}], contacts:[{id,label,value,icon}]}}
    function help()
    {
        $audience = request('audience') === 'shop' ? 'shop' : 'user';

        $rows = DB::table('contents')
            ->whereIn('type', ['faq', 'contact'])
            ->whereIn('audience', [$audience, 'all'])
            ->where('status', 1)->whereNull('deleted_at')
            ->orderBy('sort')->orderBy('id')
            ->get();

        return response()->json(['status' => true, 'data' => [
            'faq' => $rows->where('type', 'faq')->map(function ($r) {
                return ['id' => $r->id, 'title' => $r->title, 'body' => $r->body];
            })->values(),
            'contacts' => $rows->where('type', 'contact')->map(function ($r) {
                return ['id' => $r->id, 'label' => $r->title, 'value' => $r->body, 'icon' => $r->icon];
            })->values(),
        ]]);
    }

    /// GET /api/content/legal?type=2|3
    /// type=2 үйлчилгээний нөхцөл, type=3 нууцлалын бодлого.
    /// Хариу: {status, data:{title, body}} — body HTML текст, апп дотоод хуудсанд харуулна.
    function legal()
    {
        $type = (int) request('type');

        $row = DB::table('contents')
            ->where('type', $type)
            ->where('status', 1)->whereNull('deleted_at')
            ->orderBy('sort')->orderBy('id')
            ->first();

        if (!$row) {
            return response()->json(['status' => false, 'msg' => 'Агуулга олдсонгүй']);
        }

        return response()->json(['status' => true, 'data' => [
            'title' => $row->title,
            'body' => $row->body,
        ]]);
    }
}
