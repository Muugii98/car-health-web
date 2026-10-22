<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Lambda\Puzzle\Puzzle;

class PageController extends Controller
{
    function index()
    {
        $permissions = null;
        $menu = null;
        $user = Auth::user();
        if ($user) {
            $role = $user->role;
            // super (role 1) нь өөрийн permissions мөргүй тул admin (role 2)-ийнхоор үйлчилнэ
            $permission_role = $role == 1 ? 2 : $role;
            $user_group = DB::table('roles')->where('id', $permission_role)->first();
            if ($user_group) {
                if ($user_group->permissions) {
                    $permissions = json_decode($user_group->permissions);
                    $menu = DB::table('vb_schemas')->where('id', $permissions->menu_id)->first();
                    if ($menu) {
                        $menu = $menu->schema;
                    }
                }
            }
        }

        $dbSchema = Puzzle::getDBSchema();
        $gridList = DB::table('vb_schemas')->where('type', 'grid')->get();
        $cruds = DB::table('krud')->orderBy('title')->get();

        return view('admin', compact('dbSchema', 'gridList', 'cruds', 'permissions', 'menu'));
    }
}
