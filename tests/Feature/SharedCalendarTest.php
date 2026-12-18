<?php

namespace Tests\Feature;

use App\Models\Calendar;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name = '나', ?Calendar $calendar = null): User
    {
        $user = User::create(['name' => $name, 'email' => strtolower($name).uniqid().'@example.com', 'password' => 'password1']);
        $calendar?->addMember($user);

        return $user->fresh();
    }

    /** 다른 사람으로 전환 = 다른 브라우저. (같은 세션을 쓰면 auth.session 이 이전 사람 비밀번호 해시와 비교해 로그아웃시킨다) */
    private function as(User $user): static
    {
        return $this->flushSession()->actingAs($user);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/start')->assertRedirect('/login');
        $this->post('/events', ['title' => 'x'])->assertRedirect('/login');
    }

    public function test_register_logs_in_with_remember_cookie_and_goes_to_start(): void
    {
        $this->post('/register', [
            'name' => '나', 'email' => 'Me@Example.com',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertRedirect('/start')->assertCookie(auth()->guard()->getRecallerName());

        $this->assertSame('me@example.com', auth()->user()->email);
        // 캘린더가 없으면 달력 대신 시작 화면
        $this->get('/')->assertRedirect('/start');
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->user('a')->update(['email' => 'a@example.com']);
        $this->post('/register', [
            'name' => 'b', 'email' => 'a@example.com',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_with_email_and_password(): void
    {
        $this->user('a')->update(['email' => 'a@example.com']);

        $this->post('/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'A@example.com', 'password' => 'password1'])
            ->assertRedirect('/')
            ->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_create_calendar_then_partner_joins_by_code(): void
    {
        $me = $this->user('나');
        $this->as($me)->post('/calendars', ['name' => '우리'])->assertRedirect('/settings');
        $calendar = Calendar::sole();
        $this->assertSame($calendar->id, $me->fresh()->calendar_id);

        // 소문자·하이픈 섞어 입력해도 된다
        $partner = $this->user('오빠');
        $typed = strtolower(substr($calendar->invite_code, 0, 4).'-'.substr($calendar->invite_code, 4));
        $this->as($partner)->post('/join', ['code' => $typed])->assertRedirect('/');

        $this->assertSame($calendar->id, $partner->fresh()->calendar_id);
        // 서로 다른 색을 받는다
        $this->assertNotSame($me->fresh()->color, $partner->fresh()->color);
    }

    public function test_wrong_code_is_rejected(): void
    {
        $this->as($this->user())->post('/join', ['code' => 'NOPE-NOPE'])->assertSessionHasErrors('code');
    }

    public function test_invite_link_sends_guest_through_register_and_back(): void
    {
        $calendar = Calendar::create(['name' => '우리']);
        $this->user('나', $calendar);
        $link = "/join/{$calendar->invite_code}";

        $this->get($link)->assertRedirect('/login');
        $this->get('/register')->assertSee('초대 링크로 들어왔어요');
        $this->post('/register', [
            'name' => '오빠', 'email' => 'oppa@example.com',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertRedirect($link);

        $this->get($link)->assertOk()->assertSee('우리')->assertSee('참가하기');
        $this->post('/join', ['code' => $calendar->invite_code])->assertRedirect('/');
        $this->assertSame(2, $calendar->members()->count());
    }

    public function test_cannot_join_second_calendar(): void
    {
        $mine = Calendar::create(['name' => 'mine']);
        $other = Calendar::create(['name' => 'other']);
        $me = $this->user('나', $mine);

        $this->as($me)->get("/join/{$other->invite_code}")->assertSee('이미');
        $this->post('/join', ['code' => $other->invite_code])->assertSessionHasErrors('code');
        $this->assertSame($mine->id, $me->fresh()->calendar_id);
    }

    public function test_regenerated_code_invalidates_old_one(): void
    {
        $calendar = Calendar::create(['name' => '우리']);
        $old = $calendar->invite_code;
        $this->as($this->user('나', $calendar))->post('/settings/invite')->assertRedirect();

        $this->assertNotSame($old, $calendar->fresh()->invite_code);
        $this->as($this->user('오빠'))->post('/join', ['code' => $old])->assertSessionHasErrors('code');
    }

    public function test_create_update_delete_event(): void
    {
        $calendar = Calendar::create(['name' => '우리']);
        $me = $this->user('나', $calendar);
        $partner = $this->user('오빠', $calendar);
        $this->as($me);

        $this->post('/events', [
            'title' => '제주 여행', 'owner_id' => '',
            'start_date' => '2026-10-30', 'end_date' => '2026-11-02',
        ])->assertRedirect('/?year=2026&month=10');

        $event = Event::sole();
        $this->assertSame($calendar->id, $event->calendar_id);
        $this->assertNull($event->owner_id);

        // 11월 화면에도 걸쳐서 보인다
        $this->get('/?year=2026&month=11')->assertSee('제주 여행');

        $this->put("/events/{$event->id}", [
            'title' => '저녁 7시 회식', 'owner_id' => (string) $partner->id,
            'start_date' => '2026-10-15', 'end_date' => '2026-10-15',
        ])->assertRedirect();
        $this->assertSame('저녁 7시 회식', $event->fresh()->title);
        $this->assertSame($partner->id, $event->fresh()->owner_id);
        $this->get('/?year=2026&month=10')->assertSee('저녁 7시 회식');

        $this->delete("/events/{$event->id}")->assertRedirect();
        $this->assertSame(0, Event::count());
    }

    public function test_end_before_start_is_rejected(): void
    {
        $this->as($this->user('나', Calendar::create(['name' => '우리'])));

        $this->post('/events', [
            'title' => 'x',
            'start_date' => '2026-10-15', 'end_date' => '2026-10-14',
        ])->assertSessionHasErrors('end_date');
        $this->assertSame(0, Event::count());
    }

    public function test_optional_times(): void
    {
        $this->as($this->user('나', Calendar::create(['name' => '우리'])));

        $this->post('/events', [
            'title' => '회식', 'owner_id' => '',
            'start_date' => '2026-10-15', 'end_date' => '2026-10-15',
            'start_time' => '19:00', 'end_time' => '21:30',
        ])->assertRedirect();
        $event = Event::sole();
        $this->assertSame('19:00–21:30', $event->timeLabel());
        $this->get('/?year=2026&month=10')->assertSee('19:00');

        // 시간 지우면 하루 종일, 종료 시간만 있으면 버린다
        $this->put("/events/{$event->id}", [
            'title' => '회식', 'start_date' => '2026-10-15', 'end_date' => '2026-10-15', 'end_time' => '21:00',
        ])->assertRedirect();
        $this->assertNull($event->fresh()->start_time);
        $this->assertNull($event->fresh()->end_time);

        // 같은 날 종료가 시작보다 이르면 거절
        $this->post('/events', [
            'title' => 'x', 'start_date' => '2026-10-15', 'end_date' => '2026-10-15',
            'start_time' => '19:00', 'end_time' => '18:00',
        ])->assertSessionHasErrors('end_time');
    }

    public function test_other_calendars_are_invisible(): void
    {
        $ours = Calendar::create(['name' => 'ours']);
        $theirs = Calendar::create(['name' => 'theirs']);
        $me = $this->user('나', $ours);
        $stranger = $this->user('남', $theirs);

        $event = new Event(['title' => '비밀 일정', 'start_date' => '2026-10-15', 'end_date' => '2026-10-15']);
        $event->calendar_id = $theirs->id;
        $event->save();

        $this->as($me);
        $this->get('/?year=2026&month=10')->assertDontSee('비밀 일정');
        $this->put("/events/{$event->id}", ['title' => 'x', 'start_date' => '2026-10-15', 'end_date' => '2026-10-15'])
            ->assertNotFound();
        $this->delete("/events/{$event->id}")->assertNotFound();
        // 다른 캘린더 사람을 담당자로 지정할 수 없다
        $this->post('/events', [
            'title' => 'x', 'owner_id' => (string) $stranger->id,
            'start_date' => '2026-10-15', 'end_date' => '2026-10-15',
        ])->assertSessionHasErrors('owner_id');
    }

    public function test_change_password_rotates_remember_token(): void
    {
        $me = $this->user('나', Calendar::create(['name' => '우리']));
        $before = $me->remember_token;

        $this->as($me)->put('/settings/password', [
            'current_password' => 'wrong', 'password' => 'newpass12', 'password_confirmation' => 'newpass12',
        ])->assertSessionHasErrors('current_password');

        $this->put('/settings/password', [
            'current_password' => 'password1', 'password' => 'newpass12', 'password_confirmation' => 'newpass12',
        ])->assertSessionHasNoErrors();

        $this->assertNotSame($before, $me->fresh()->remember_token);
        $this->assertAuthenticatedAs($me);
    }

    public function test_last_member_leaving_deletes_calendar(): void
    {
        $calendar = Calendar::create(['name' => '우리']);
        $me = $this->user('나', $calendar);
        $partner = $this->user('오빠', $calendar);
        $event = new Event(['title' => 'x', 'start_date' => '2026-10-15', 'end_date' => '2026-10-15']);
        $event->calendar_id = $calendar->id;
        $event->save();

        $this->as($partner)->post('/settings/leave')->assertRedirect('/start');
        $this->assertNotNull($calendar->fresh());

        $this->as($me)->post('/settings/leave')->assertRedirect('/start');
        $this->assertNull($calendar->fresh());
        $this->assertSame(0, Event::count());
    }
}
