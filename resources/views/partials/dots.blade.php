{{-- '함께': 멤버 색 점을 겹쳐서 --}}
<span class="dots">@foreach ($members as $m)<i style="--d: {{ $m->color }}"></i>@endforeach</span>
