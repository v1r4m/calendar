{{-- 초대 링크를 눌렀는데 로그인이 안 돼 있어서 온 경우 --}}
@if (str_contains((string) session('url.intended'), '/join/'))
  <p class="invite-hint">초대 링크로 들어왔어요</p>
@endif
