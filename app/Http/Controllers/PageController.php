<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdminOnly;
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
        // Дэлгүүр / засварын газар (role 3 | 5): зөвхөн өөрийн хянах самбар харна.
        // Цэсийг MenuNav.vue програмаас тогтоох тул эрхийн схем хоосон байна.
        $isShop = $user && in_array((int) $user->role, AdminOnly::SHOP_ROLES, true);
        if ($isShop) {
            $permissions = (object) [
                'menu_id' => null,
                'default_menu' => '/dashboard',
                'extra' => null,
                'permissions' => (object) [],
            ];
            $menu = null;
        } elseif ($user) {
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

        return view('admin', compact('dbSchema', 'gridList', 'cruds', 'permissions', 'menu', 'isShop'));
    }

    /// Нууцлалын бодлого (type=3), үйлчилгээний нөхцөл (type=2) — `contents`
    /// хүснэгтээс уншина. Олдоггүй бол fallback текст.
    function legal($type = null)
    {
        $type = (int) ($type ?? request()->route('type'));
        $row = DB::table('contents')
            ->where('type', $type)
            ->where('status', 1)->whereNull('deleted_at')
            ->orderBy('sort')->orderBy('id')
            ->first();

        $title = $row->title ?? ($type === 3 ? 'Нууцлалын бодлого' : 'Үйлчилгээний нөхцөл');
        $body = $row->body ?? '';
        if ($body === '') {
            $body = '<p>Агуулга тун удахгүй нэмэгдэнэ.</p>';
        }

        return view('legal', ['title' => $title, 'body' => $body]);
    }
}
