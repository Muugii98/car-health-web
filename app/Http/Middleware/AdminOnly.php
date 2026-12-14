<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/// Админ вэб (/admin/*) — анхдагчаар зөвхөн админ эрхтэй (role 4) хэрэглэгч.
/// `jwt` middleware-ийн дараа ажиллана (тэр нь нэвтэрсэн хэрэглэгчийг тогтооно).
/// Дэлгүүр / засварын газар (role 3 | 5) өөрийн хянах самбарт нэвтрэх бол
/// зам дээр эрхийг заана: `->middleware('admin:4,3,5,7')`.
/// Дэлгүүрийн шалгагч (role 7) ч дэлгүүр шиг нэвтэрч, өөрийн самбарыг харна.
/// Апп-ын хэрэглэгчийн token-оор админ API-д хандахыг хаана.
class AdminOnly
{
    const ADMIN_ROLES = [4];
    const SHOP_ROLES = [3, 5, 7];

    public function handle(Request $request, Closure $next, ...$roles)
    {
        $allowed = $roles ? array_map('intval', $roles) : self::ADMIN_ROLES;
        $user = auth()->user();
        if ($user && in_array((int) $user->role, $allowed, true)) {
            return $next($request);
        }
        if ($request->is('admin/api/*') || $request->expectsJson()) {
            return response()->json(['status' => false, 'msg' => 'Админ эрх шаардлагатай'], 403);
        }
        abort(403, 'Админ эрх шаардлагатай');
    }
}
