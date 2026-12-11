<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class FixGridPaginate
{
    public function handle(Request $request, Closure $next)
    {
        if (str_contains($request->path(), 'lambda/puzzle/grid/data')) {
            $paginate = $request->query('paginate');
            if (!is_numeric($paginate) || (int) $paginate <= 0) {
                $request->query->set('paginate', 50);
            }
            $page = $request->query('page');
            if (!is_numeric($page) || (int) $page <= 0) {
                $request->query->set('page', 1);
            }
        }

        return $next($request);
    }
}
