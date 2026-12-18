<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 프록시 체인(eta-caddy → calendar-web, 둘 다 도커 내부망) 뒤에 있으므로
        // 사설 대역 프록시의 X-Forwarded-* 를 신뢰해 HTTPS 스킴과 실제 접속 IP 를 인식한다.
        // (로그인 시도 제한이 IP 기준이라 실제 IP 가 중요)
        $middleware->trustProxies(at: ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '127.0.0.1']);

        $middleware->alias(['calendar' => \App\Http\Middleware\EnsureHasCalendar::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
