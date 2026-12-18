@extends('layout')

@section('title', '초대 · 공유 캘린더')
@section('body-class', 'login-page')

@section('content')
  <div class="login-box">
    @if (! $calendar)
      <h1>초대 링크가 맞지 않아요</h1>
      <p class="login-hint">링크가 바뀌었을 수 있어요. 초대한 사람에게 새 링크를 받아 주세요.</p>
      <a class="btn" href="{{ route('start') }}">돌아가기</a>
    @elseif ($current)
      <h1>{{ $calendar->name }}</h1>
      <p class="login-hint">
        이미 ‘{{ $current->name }}’ 캘린더에 참여 중이에요.<br />
        캘린더는 하나만 참여할 수 있어서, 설정에서 지금 캘린더를 나간 뒤 다시 링크를 눌러 주세요.
      </p>
      <a class="btn" href="{{ route('settings') }}">설정으로</a>
    @else
      <h1>{{ $calendar->name }}</h1>
      <div class="legend">
        @foreach ($calendar->members as $m)
          <span class="chip"><span class="dot" style="background: {{ $m->color }}"></span>{{ $m->name }}</span>
        @endforeach
      </div>
      <p class="login-hint">이 캘린더에 초대받았어요</p>
      <form method="POST" action="{{ route('join') }}">
        @csrf
        <input type="hidden" name="code" value="{{ $calendar->invite_code }}" />
        <button type="submit" class="btn primary wide">참가하기</button>
      </form>
      @error('code')<p class="form-error">{{ $message }}</p>@enderror
    @endif
  </div>
@endsection
