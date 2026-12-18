<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** 캘린더가 아직 없는 사람: 만들기 / 참가하기 */
class OnboardingController extends Controller
{
    public function start(Request $request): View|RedirectResponse
    {
        if ($request->user()->calendar_id) {
            return redirect()->route('calendar');
        }

        return view('start');
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:30']], [], ['name' => '캘린더 이름']);
        $user = $request->user();
        if ($user->calendar_id) {
            return redirect()->route('calendar');
        }

        DB::transaction(function () use ($data, $user) {
            Calendar::create($data)->addMember($user);
        });

        return redirect()->route('settings')->with('status', '캘린더를 만들었어요. 아래 초대 링크를 보내 보세요!');
    }

    /** 초대 링크로 들어온 화면: 어떤 캘린더인지 보여주고 참가 버튼 */
    public function show(Request $request, string $code): View|RedirectResponse
    {
        $calendar = Calendar::findByCode($code);
        $user = $request->user();
        if ($calendar && $user->calendar_id === $calendar->id) {
            return redirect()->route('calendar');
        }

        return view('join', [
            'calendar' => $calendar,
            'current' => $user->calendar,
        ]);
    }

    public function join(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']], [], ['code' => '초대 코드']);
        $user = $request->user();
        $calendar = Calendar::findByCode($request->input('code'));

        if (! $calendar) {
            return back()->withInput()->withErrors(['code' => '초대 코드가 맞지 않아요. 다시 확인해 주세요.']);
        }
        if ($user->calendar_id === $calendar->id) {
            return redirect()->route('calendar');
        }
        if ($user->calendar_id) {
            return back()->withErrors(['code' => '이미 다른 캘린더에 참여 중이에요. 설정에서 나간 뒤 참가할 수 있어요.']);
        }

        $calendar->addMember($user);

        return redirect()->route('calendar');
    }
}
