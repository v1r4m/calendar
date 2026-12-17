<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function show(Request $request): View
    {
        $calendar = $request->user()->calendar;

        return view('settings', [
            'calendar' => $calendar,
            'members' => $calendar->members,
            'palette' => config('calendar.palette'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [], ['name' => '이름', 'color' => '색']);
        $request->user()->update($data);

        return back()->with('status', '내 정보를 저장했어요.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => '현재 비밀번호가 맞지 않아요.',
        ], ['current_password' => '현재 비밀번호', 'password' => '새 비밀번호']);

        $user = $request->user();
        $user->password = $request->input('password');
        // 다른 기기의 자동로그인을 끊고(remember_token 교체), 이 기기는 새 토큰으로 다시 로그인
        $user->setRememberToken(Str::random(60));
        $user->save();
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return back()->with('status', '비밀번호를 바꿨어요. 다른 기기에선 다시 로그인해야 해요.');
    }

    public function updateCalendar(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:30']], [], ['name' => '캘린더 이름']);
        $request->user()->calendar->update($data);

        return back()->with('status', '캘린더 이름을 바꿨어요.');
    }

    public function regenerateCode(Request $request): RedirectResponse
    {
        $request->user()->calendar->regenerateCode();

        return back()->with('status', '새 초대 코드를 만들었어요. 이전 코드와 링크는 이제 안 돼요.');
    }

    public function leave(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->calendar->removeMember($user);

        return redirect()->route('start');
    }
}
