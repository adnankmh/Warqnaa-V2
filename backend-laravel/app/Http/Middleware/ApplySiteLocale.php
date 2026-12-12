<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApplySiteLocale
{
    public function handle(Request $request, Closure $next)
    {
        // The session is available here, after Laravel's StartSession middleware.
        $locale = $request->session()->get('warqna_locale', app()->getLocale());
        app()->setLocale(in_array($locale, ['ar','en'], true) ? $locale : 'ar');
        return $next($request);
    }
}
