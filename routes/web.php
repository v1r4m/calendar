<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    // 비밀번호 대입 방지: IP당 분당 5회
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,60');
});

// auth.session: 비밀번호가 바뀌면 다른 기기에 열려 있던 세션도 끊는다
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 캘린더가 없어도 되는 화면
    Route::get('/start', [OnboardingController::class, 'start'])->name('start');
    Route::post('/calendars', [OnboardingController::class, 'create'])->name('calendars.create');
    Route::get('/join/{code}', [OnboardingController::class, 'show'])->name('join.show');
    // 코드 대입 방지
    Route::post('/join', [OnboardingController::class, 'join'])->name('join')->middleware('throttle:10,1');

    Route::middleware('calendar')->group(function () {
        Route::get('/', [CalendarController::class, 'index'])->name('calendar');
        Route::post('/events', [CalendarController::class, 'store'])->name('events.store');
        Route::put('/events/{event}', [CalendarController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [CalendarController::class, 'destroy'])->name('events.destroy');

        Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
        Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
        Route::put('/settings/calendar', [SettingsController::class, 'updateCalendar'])->name('settings.calendar');
        Route::post('/settings/invite', [SettingsController::class, 'regenerateCode'])->name('settings.invite');
        Route::post('/settings/leave', [SettingsController::class, 'leave'])->name('settings.leave');
    });
});
