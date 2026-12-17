@extends('layout')

@section('title', '설정 · '.$calendar->name)

@section('content')
  @php($me = auth()->user())
  <header class="topbar">
    <div class="nav">
      <a class="btn" href="{{ route('calendar') }}" title="캘린더로">‹</a>
      <h1>설정</h1>
    </div>
  </header>

  <main class="settings">
    @if (session('status'))
      <div class="banner">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
      <div class="banner error">
        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
      </div>
    @endif

    {{-- 초대 --}}
    <section class="card">
      <h2>초대하기</h2>
      <p class="muted">링크를 보내거나, 상대가 ‘참가하기’에서 코드를 입력하면 돼요.</p>
      @php($link = route('join.show', $calendar->invite_code))
      <div class="invite">
        <div class="invite-code">{{ $calendar->displayCode() }}</div>
        <div class="invite-link">
          <input type="text" value="{{ $link }}" readonly id="invite-link" />
          <button type="button" class="btn primary" data-copy="{{ $link }}">링크 복사</button>
          <button type="button" class="btn" data-share="{{ $link }}" data-title="{{ $calendar->name }}" hidden>공유</button>
        </div>
      </div>
      <form method="POST" action="{{ route('settings.invite') }}"
            data-confirm="새 코드를 만들면 지금 코드와 링크는 더 이상 쓸 수 없어요. 계속할까요?">
        @csrf
        <button type="submit" class="btn small">코드 새로 만들기</button>
      </form>
    </section>

    {{-- 캘린더 --}}
    <section class="card">
      <h2>캘린더</h2>
      <form method="POST" action="{{ route('settings.calendar') }}" class="inline-form">
        @csrf @method('PUT')
        <input type="text" name="name" value="{{ $calendar->name }}" maxlength="30" required />
        <button type="submit" class="btn">이름 저장</button>
      </form>
      <div class="legend">
        @foreach ($members as $m)
          <span class="chip"><span class="dot" style="background: {{ $m->color }}"></span>{{ $m->name }}@if ($m->is($me)) (나)@endif</span>
        @endforeach
      </div>
    </section>

    {{-- 내 정보 --}}
    <section class="card">
      <h2>내 정보</h2>
      <p class="muted">{{ $me->email }}</p>
      <form method="POST" action="{{ route('settings.profile') }}" class="stack">
        @csrf @method('PUT')
        <label>이름<input type="text" name="name" value="{{ $me->name }}" maxlength="30" required /></label>
        <div class="colors">
          @foreach ($palette as $c)
            <label style="--c: {{ $c }}" title="{{ $c }}"><input type="radio" name="color" value="{{ $c }}" @checked($me->color === $c) /></label>
          @endforeach
        </div>
        <button type="submit" class="btn primary">저장</button>
      </form>
    </section>

    {{-- 비밀번호 --}}
    <section class="card">
      <h2>비밀번호 바꾸기</h2>
      <form method="POST" action="{{ route('settings.password') }}" class="stack">
        @csrf @method('PUT')
        <input type="password" name="current_password" placeholder="현재 비밀번호" autocomplete="current-password" required />
        <input type="password" name="password" placeholder="새 비밀번호 (8자 이상)" autocomplete="new-password" minlength="8" required />
        <input type="password" name="password_confirmation" placeholder="새 비밀번호 확인" autocomplete="new-password" minlength="8" required />
        <button type="submit" class="btn">바꾸기</button>
      </form>
    </section>

    <section class="card quiet">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn">로그아웃</button>
      </form>
      <form method="POST" action="{{ route('settings.leave') }}"
            data-confirm="{{ $members->count() === 1
              ? '마지막 멤버라서 나가면 캘린더와 모든 일정이 지워져요. 정말 나갈까요?'
              : '‘'.$calendar->name.'’ 캘린더에서 나갈까요? 다시 들어오려면 초대가 필요해요.' }}">
        @csrf
        <button type="submit" class="btn danger">캘린더 나가기</button>
      </form>
    </section>
  </main>

  <script>
    (function () {
      document.querySelectorAll("form[data-confirm]").forEach(function (f) {
        f.addEventListener("submit", function (e) { if (!window.confirm(f.dataset.confirm)) e.preventDefault(); });
      });

      var copyBtn = document.querySelector("[data-copy]");
      copyBtn.addEventListener("click", function () {
        var done = function () { copyBtn.textContent = "복사됨 ✓"; setTimeout(function () { copyBtn.textContent = "링크 복사"; }, 1500); };
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(copyBtn.dataset.copy).then(done);
        } else {
          var input = document.getElementById("invite-link");
          input.select();
          document.execCommand("copy");
          done();
        }
      });

      // 모바일: 카톡 등으로 바로 공유
      var shareBtn = document.querySelector("[data-share]");
      if (navigator.share) {
        shareBtn.hidden = false;
        shareBtn.addEventListener("click", function () {
          navigator.share({ title: shareBtn.dataset.title, text: "같이 쓰는 캘린더에 초대할게요", url: shareBtn.dataset.share }).catch(function () {});
        });
      }
    })();
  </script>
@endsection
