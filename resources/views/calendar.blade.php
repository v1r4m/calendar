@extends('layout')

@section('title', $grid->month->format('Y년 n월').' · '.$calendar->name)

@section('content')
  @php($me = auth()->user())
  <header class="topbar">
    <div class="nav">
      <h1>{{ $grid->month->format('Y년 n월') }}</h1>
      <div class="nav-buttons">
        <a class="btn" href="{{ route('calendar', ['year' => $prev->year, 'month' => $prev->month]) }}" title="이전 달">‹</a>
        <a class="btn today-btn" href="{{ route('calendar') }}">오늘</a>
        <a class="btn" href="{{ route('calendar', ['year' => $next->year, 'month' => $next->month]) }}" title="다음 달">›</a>
      </div>
    </div>
    <div class="side">
      <div class="legend">
        @foreach ($members as $m)
          <span class="chip"><span class="dot" style="background: {{ $m->color }}"></span>{{ $m->name }}</span>
        @endforeach
        <span class="chip">@include('partials.dots')함께</span>
      </div>
      <button type="button" class="btn primary new-event" data-new-event aria-label="일정 추가"><span class="plus">+</span><span class="label">&nbsp;일정</span></button>
      <a class="btn icon settings-link" href="{{ route('settings') }}" title="설정 · 초대 ({{ $me->name }})" aria-label="설정">⚙</a>
    </div>
  </header>

  @if ($members->count() === 1)
    <div class="banner">아직 혼자예요. <a href="{{ route('settings') }}">초대 링크 보내기 →</a></div>
  @endif

  @if ($errors->any())
    <div class="banner error">
      @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
  @endif

  <div class="weekday-row">
    @foreach ($grid->weekdayHeaders() as $h)
      <div class="weekday {{ $h === '일' ? 'sun' : ($h === '토' ? 'sat' : '') }}">{{ $h }}</div>
    @endforeach
  </div>

  <div class="grid">
    @foreach ($weeks as $week)
      <div class="week">
        @foreach ($week as $cell)
          @php($d = $cell['date'])
          <div class="cell {{ $cell['in_month'] ? '' : 'muted' }} {{ $cell['is_today'] ? 'today' : '' }}"
               data-date="{{ $d->toDateString() }}"
               data-label="{{ $d->month }}월 {{ $d->day }}일 ({{ ['일','월','화','수','목','금','토'][$d->dayOfWeek] }})">
            <div class="daynum {{ $cell['is_today'] ? 'today-num' : '' }}">
              @if ($d->day === 1){{ $d->month }}월 @endif{{ $d->day }}
            </div>
            {{-- 모바일 전용: 칸 안에 들어가는 작은 일정 칩 --}}
            <div class="cell-chips">
              @foreach (array_slice($cell['events'], 0, 5) as $ev)
                <span class="chip-ev" style="{{ $ev->isTogether() ? '--stripe: '.$togetherStripe : '--c: '.$ev->color() }}">{{ $ev->title }}</span>
              @endforeach
              @if (count($cell['events']) > 5)<span class="chip-more">+{{ count($cell['events']) - 5 }}</span>@endif
            </div>
            <div class="events">
              @foreach ($cell['events'] as $ev)
                <button type="button" class="event {{ $ev->isTogether() ? 'together' : '' }}"
                        @unless ($ev->isTogether()) style="--c: {{ $ev->color() }}" @endunless
                        data-event="{{ json_encode($ev->toFormData()) }}"
                        title="{{ $ev->timeLabel() ? $ev->timeLabel().' ' : '' }}{{ $ev->title }} · {{ $ev->ownerLabel() }}">
                  @if ($ev->isTogether())
                    @include('partials.dots')
                  @endif
                  @if ($ev->timeLabel())<span class="etime">{{ $ev->start_time }}</span>@endif
                  <span class="etitle">{{ $ev->title }}</span>
                  @if ($ev->timeLabel())<span class="etime-full">{{ $ev->timeLabel() }}</span>@endif
                </button>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    @endforeach
  </div>

  {{-- 팝업: 날짜 상세(모바일) / 일정 추가·수정 폼 --}}
  <div id="modal" class="modal" aria-hidden="true">
    <div class="sheet">
      {{-- 날짜 상세 --}}
      <section class="pane" data-pane="day">
        <div class="sheet-head">
          <span class="modal-title"></span>
          <button type="button" class="modal-close" aria-label="닫기">✕</button>
        </div>
        <div class="day-events"></div>
        <button type="button" class="btn primary wide" data-add-on-day>+ 이 날 일정 추가</button>
      </section>

      {{-- 추가/수정 폼 --}}
      <section class="pane" data-pane="form">
        <div class="sheet-head">
          <span class="modal-title form-title">새 일정</span>
          <button type="button" class="modal-close" aria-label="닫기">✕</button>
        </div>
        <form id="event-form" method="POST" action="{{ route('events.store') }}"
              data-store="{{ route('events.store') }}" data-update="{{ url('/events') }}">
          @csrf
          <input type="hidden" name="_method" value="POST" />
          <input class="title-input" type="text" name="title" maxlength="100" placeholder="제목" required />

          <div class="who">
            @foreach ($members as $m)
              <label style="--c: {{ $m->color }}"><input type="radio" name="owner_id" value="{{ $m->id }}" /> {{ $m->name }}</label>
            @endforeach
            <label class="together"><input type="radio" name="owner_id" value="" /> @include('partials.dots') 함께</label>
          </div>

          <div class="row">
            <label>시작<input type="date" name="start_date" required /></label>
            <label>종료<input type="date" name="end_date" required /></label>
          </div>
          <div class="row">
            <label>시작 시간<input type="time" name="start_time" /></label>
            <label>종료 시간<input type="time" name="end_time" /></label>
          </div>

          <textarea name="memo" rows="3" maxlength="2000" placeholder="메모"></textarea>

          <div class="actions">
            <button type="button" class="btn danger" data-delete>삭제</button>
            <span class="spacer"></span>
            <button type="button" class="btn modal-close">취소</button>
            <button type="submit" class="btn primary">저장</button>
          </div>
        </form>
        <form id="delete-form" method="POST" action="">
          @csrf
          @method('DELETE')
        </form>
      </section>
    </div>
  </div>

  <script>
    (function () {
      var ME = {{ (int) $me->id }};
      var TODAY = @json(now()->toDateString());
      var modal = document.getElementById("modal");
      var form = document.getElementById("event-form");
      var delForm = document.getElementById("delete-form");
      var dayDate = null;
      var mobile = window.matchMedia("(max-width: 640px)");

      function show(pane) {
        modal.querySelectorAll(".pane").forEach(function (p) { p.hidden = p.dataset.pane !== pane; });
        modal.classList.add("show");
      }
      function close() { modal.classList.remove("show"); }

      // ev 가 있으면 수정, 없으면 date 날짜로 새 일정
      function openForm(ev, date) {
        form.reset();
        var f = form.elements;
        if (ev) {
          form.action = form.dataset.update + "/" + ev.id;
          f._method.value = "PUT";
          delForm.action = form.dataset.update + "/" + ev.id;
          f.title.value = ev.title;
          f.memo.value = ev.memo || "";
          f.start_date.value = ev.start_date;
          f.end_date.value = ev.end_date;
          f.start_time.value = ev.start_time || "";
          f.end_time.value = ev.end_time || "";
          // 나간 멤버의 일정이면 고를 수 있는 사람이 없으니 '함께'로
          (form.querySelector('[name=owner_id][value="' + (ev.owner_id || "") + '"]') ||
            form.querySelector('[name=owner_id][value=""]')).checked = true;
        } else {
          form.action = form.dataset.store;
          f._method.value = "POST";
          f.start_date.value = f.end_date.value = date || TODAY;
          form.querySelector('[name=owner_id][value="' + ME + '"]').checked = true;
        }
        modal.querySelector(".form-title").textContent = ev ? "일정 수정" : "새 일정";
        modal.querySelector("[data-delete]").hidden = !ev;
        show("form");
        if (!mobile.matches) f.title.focus();
      }

      function openDay(cell) {
        dayDate = cell.dataset.date;
        modal.querySelector('[data-pane="day"] .modal-title').textContent = cell.dataset.label;
        var list = modal.querySelector(".day-events");
        var evs = cell.querySelector(".events");
        list.innerHTML = evs.children.length ? evs.innerHTML : '<div class="modal-empty">일정이 없어요</div>';
        show("day");
      }

      document.addEventListener("click", function (e) {
        var evBtn = e.target.closest(".event");
        if (evBtn) { openForm(JSON.parse(evBtn.dataset.event)); return; }
        if (e.target.closest("[data-new-event]")) { openForm(null); return; }
        if (e.target.closest("[data-add-on-day]")) { openForm(null, dayDate); return; }
        if (e.target.closest(".modal-close") || e.target === modal) { close(); return; }
        if (e.target.closest("[data-delete]")) {
          if (window.confirm("이 일정을 삭제할까요?")) delForm.submit();
          return;
        }
        var cell = e.target.closest(".cell");
        if (cell) mobile.matches ? openDay(cell) : openForm(null, cell.dataset.date);
      });

      // 시작일을 종료일 뒤로 옮기면 종료일도 따라오게
      form.elements.start_date.addEventListener("change", function () {
        if (form.elements.end_date.value < this.value) form.elements.end_date.value = this.value;
      });
      document.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });
    })();
  </script>
@endsection
