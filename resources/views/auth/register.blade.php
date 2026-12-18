@extends('layout')

@section('title', '회원가입 · 공유 캘린더')
@section('body-class', 'login-page')

@section('content')
  <form class="login-box" method="POST" action="{{ url('/register') }}">
    @csrf
    <h1>회원가입</h1>
    @include('auth.invite-hint')
    <input type="text" name="name" value="{{ old('name') }}" maxlength="30" placeholder="이름" autocomplete="nickname" autofocus required />
    <input type="email" name="email" value="{{ old('email') }}" placeholder="이메일" autocomplete="email" required />
    <input type="password" name="password" placeholder="비밀번호 (8자 이상)" autocomplete="new-password" minlength="8" required />
    <input type="password" name="password_confirmation" placeholder="비밀번호 확인" autocomplete="new-password" minlength="8" required />
    @if ($errors->any())
      @foreach ($errors->all() as $error)<p class="form-error">{{ $error }}</p>@endforeach
    @endif
    <button type="submit" class="btn primary">가입하기</button>
    <a class="login-switch" href="{{ route('login') }}">로그인</a>
  </form>
@endsection
