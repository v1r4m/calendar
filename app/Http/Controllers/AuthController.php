<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $credentials['email'] = strtolower($credentials['email']);

        // 항상 자동로그인(remember me) — 한 번 로그인하면 400일 유지
        if (! Auth::attempt($credentials, remember: true)) {
            return back()->onlyInput('email')->withErrors(['email' => '이메일이나 비밀번호가 맞지 않아요.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('calendar'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => '이미 가입된 이메일이에요.',
        ], [
            'name' => '이름', 'email' => '이메일', 'password' => '비밀번호',
        ]);
        $data['email'] = strtolower($data['email']);

        Auth::login(User::create($data), remember: true);
        $request->session()->regenerate();

        // 초대 링크로 왔으면 그 참가 화면으로, 아니면 캘린더 만들기/참가하기
        return redirect()->intended(route('start'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
