@extends('layout')

@section('title', '시작하기 · 공유 캘린더')
@section('body-class', 'login-page')

@section('content')
  <div class="start">
    <form class="login-box" method="POST" action="{{ route('calendars.create') }}">
      @csrf
      <h1>공유 캘린더 만들기</h1>
      <input type="text" name="name" value="{{ old('name', '우리 캘린더') }}" maxlength="30" placeholder="캘린더 이름" required />
      @error('name')<p class="form-error">{{ $message }}</p>@enderror
      <button type="submit" class="btn primary">만들기</button>
    </form>

    <form class="login-box" method="POST" action="{{ route('join') }}">
      @csrf
      <h1>공유 캘린더 참가하기</h1>
      <input type="text" name="code" value="{{ old('code') }}" maxlength="20" placeholder="초대 코드"
             autocapitalize="characters" autocomplete="off" spellcheck="false" class="code-input" required />
      @error('code')<p class="form-error">{{ $message }}</p>@enderror
      <button type="submit" class="btn primary">참가하기</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="start-logout">
      @csrf
      <button type="submit" class="chip link">로그아웃</button>
    </form>
  </div>
@endsection
