<?php

namespace App\Support;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** 월간 달력 그리드: 앞뒤 달 채움 날짜를 포함한 주 단위 배열 */
class MonthGrid
{
    public readonly CarbonImmutable $month;

    public readonly CarbonImmutable $first;

    public readonly CarbonImmutable $last;

    public function __construct(int $year, int $month)
    {
        $this->month = CarbonImmutable::create($year, $month, 1);
        $weekStart = config('calendar.week_start') === 'monday'
            ? CarbonImmutable::MONDAY
            : CarbonImmutable::SUNDAY;
        $this->first = $this->month->startOfWeek($weekStart);
        $this->last = $this->month->endOfMonth()->startOfDay()->endOfWeek($weekStart === 0 ? 6 : 0)->startOfDay();
    }

    /** @return string[] */
    public function weekdayHeaders(): array
    {
        $days = ['일', '월', '화', '수', '목', '금', '토'];

        return config('calendar.week_start') === 'monday'
            ? [...array_slice($days, 1), $days[0]]
            : $days;
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return array<int, array<int, array{date: CarbonImmutable, in_month: bool, is_today: bool, events: Event[]}>>
     */
    public function weeks(Collection $events): array
    {
        // 여러 날짜에 걸친 일정은 걸친 날마다 넣는다
        $buckets = [];
        foreach ($events as $event) {
            $day = CarbonImmutable::parse($event->start_date)->max($this->first);
            $end = CarbonImmutable::parse($event->end_date)->min($this->last);
            for (; $day->lte($end); $day = $day->addDay()) {
                $buckets[$day->toDateString()][] = $event;
            }
        }

        // 먼저 시작한(여러 날 걸친) 일정이 위로, 같으면 등록 순
        $sort = fn (Event $a, Event $b) => [$a->start_date, (string) $a->start_time, $a->id] <=> [$b->start_date, (string) $b->start_time, $b->id];

        $today = CarbonImmutable::today();
        $weeks = [];
        for ($day = $this->first; $day->lte($this->last); $day = $day->addDay()) {
            $dayEvents = $buckets[$day->toDateString()] ?? [];
            usort($dayEvents, $sort);
            $weeks[intdiv((int) $this->first->diffInDays($day), 7)][] = [
                'date' => $day,
                'in_month' => $day->month === $this->month->month,
                'is_today' => $day->equalTo($today),
                'events' => $dayEvents,
            ];
        }

        return $weeks;
    }
}
