@extends('layout')

@section('title', '로그인 · 공유 캘린더')
@section('body-class', 'login-page')

@section('content')
  <form class="login-box" method="POST" action="{{ url('/login') }}">
    @csrf
    <h1>공유 캘린더</h1>
    @include('auth.invite-hint')
    <input type="email" name="email" value="{{ old('email') }}" placeholder="이메일" autocomplete="email" autofocus required />
    <input type="password" name="password" placeholder="비밀번호" autocomplete="current-password" required />
    @error('email')
      <p class="form-error">{{ $message }}</p>
    @enderror
    <button type="submit" class="btn primary">로그인</button>
    <a class="login-switch" href="{{ route('register') }}">회원가입</a>
  </form>
@endsection
