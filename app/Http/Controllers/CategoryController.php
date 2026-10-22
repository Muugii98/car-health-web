<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/// Сэлбэгийн ангилал ба сэлбэгүүд (`categories`, `parts`): /api/category/*
class CategoryController extends Controller
{
    /// GET /api/category/list   (нэвтрэлт шаардахгүй)
    /// Хариу: {status, data:[{id,name,icon,parts:[{id,name,hint,icon,positions:[],is_popular}]}]}
    function list()
    {
        $parts = DB::table('parts')->whereNull('deleted_at')
            ->orderBy('sort')->orderBy('id')->get()->groupBy('category_id');

        $data = DB::table('categories')->whereNull('deleted_at')
            ->orderBy('sort')->orderBy('id')->get()
            ->map(function ($c) use ($parts) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'icon' => $c->icon,
                    'parts' => ($parts[$c->id] ?? collect())->map(function ($p) {
                        return [
                            'id' => $p->id,
                            'name' => $p->name,
                            'hint' => $p->hint,
                            'icon' => $p->icon,
                            'positions' => $p->positions ? (json_decode($p->positions, true) ?: []) : [],
                            'is_popular' => (bool) $p->is_popular,
                        ];
                    })->values(),
                ];
            })->values();

        return response()->json(['status' => true, 'data' => $data]);
    }
}
