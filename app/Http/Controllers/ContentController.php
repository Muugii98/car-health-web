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
}
