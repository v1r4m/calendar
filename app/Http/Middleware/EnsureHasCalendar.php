<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 캘린더가 없으면 만들기/참가하기 화면으로 */
class EnsureHasCalendar
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->calendar_id) {
            return redirect()->route('start');
        }

        return $next($request);
    }
}
