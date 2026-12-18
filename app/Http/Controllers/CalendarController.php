<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\MonthGrid;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $today = CarbonImmutable::today();
        $year = $request->integer('year', $today->year);
        $month = $request->integer('month', $today->month);
        if ($year < 1900 || $year > 2200 || $month < 1 || $month > 12) {
            [$year, $month] = [$today->year, $today->month];
        }

        $calendar = $request->user()->calendar;
        $grid = new MonthGrid($year, $month);
        $events = $calendar->events()->with('owner')
            ->overlapping($grid->first->toDateString(), $grid->last->toDateString())
            ->get();

        return view('calendar', [
            'grid' => $grid,
            'weeks' => $grid->weeks($events),
            'prev' => $grid->month->subMonth(),
            'next' => $grid->month->addMonth(),
            'calendar' => $calendar,
            'members' => $calendar->members,
            'togetherStripe' => $this->togetherStripe($calendar->members),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = new Event($this->validated($request));
        $event->calendar_id = $request->user()->calendar_id;
        $event->created_by = $request->user()->id;
        $event->save();

        return $this->backToMonth($event);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $event->update($this->validated($request));

        return $this->backToMonth($event);
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $event->delete();

        return $this->backToMonth($event);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'memo' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', function ($attr, $value, $fail) use ($request) {
                if ($request->start_date === $request->end_date && $request->start_time && $value < $request->start_time) {
                    $fail('종료 시간은 시작 시간 이후여야 해요.');
                }
            }],
            // 같은 캘린더 멤버만 (null = 함께)
            'owner_id' => ['nullable', Rule::exists('users', 'id')->where('calendar_id', $request->user()->calendar_id)],
        ], [], [
            'title' => '제목', 'start_date' => '시작일', 'end_date' => '종료일', 'start_time' => '시작 시간', 'end_time' => '종료 시간',
        ]);

        $data += ['owner_id' => null, 'start_time' => null, 'end_time' => null];
        // 시작 시간 없이 종료 시간만 있는 건 의미가 없다
        if (! $data['start_time']) {
            $data['end_time'] = null;
        }

        return $data;
    }

    /** '함께' 모바일 칩의 왼쪽 선: 멤버 색을 위아래로 나눈 그라데이션 */
    private function togetherStripe(Collection $members): string
    {
        $n = max($members->count(), 1);
        $stops = $members->values()->map(fn ($m, $i) => sprintf('%s %d%% %d%%', $m->color, $i * 100 / $n, ($i + 1) * 100 / $n));

        return 'linear-gradient('.$stops->implode(', ').')';
    }

    /** 다른 캘린더의 일정은 없는 것처럼 */
    private function authorizeEvent(Request $request, Event $event): void
    {
        abort_unless($event->calendar_id === $request->user()->calendar_id, 404);
    }

    private function backToMonth(Event $event): RedirectResponse
    {
        return redirect()->route('calendar', [
            'year' => $event->start_date->year,
            'month' => $event->start_date->month,
        ]);
    }
}
