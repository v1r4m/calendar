# 우리 캘린더 (calendar.viram.dev)

초대받은 사람끼리 쓰는 공유 캘린더. Laravel + SQLite.

- 이메일로 회원가입/로그인. 한 번 로그인하면 자동로그인(remember me, 400일). 메일 발송은 없다(인증·재설정 메일 없음).
- 로그인 후 **공유 캘린더 만들기** 또는 **참가하기**(초대 코드 입력). 한 사람은 캘린더 하나에만 속한다.
- 초대: 설정 화면의 코드(`ABCD-EFGH`)나 링크(`/join/{code}`). 로그인 안 한 사람이 링크를 누르면
  가입/로그인 후 참가 화면으로 돌아온다. 코드는 만료 없음, '코드 새로 만들기'로 이전 코드를 무효화.
- 일정: 날짜(여러 날 가능) + 제목. 시간은 제목에 적는다("저녁 7시 회식").
  누구 일정인지(멤버별 색 / 함께)에 따라 색 구분.
- 비밀번호 변경은 설정 화면에서(다른 기기 자동로그인 해제). 잊었으면 서버에서 `php artisan user:password <email>`.
- 시도 제한: 로그인 IP당 분당 5회, 가입 시간당 10회, 코드 참가 분당 10회.

## 로컬 실행 (PHP 설치 없이 Docker 로)

```bash
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
touch database/database.sqlite
docker compose run --rm app php artisan migrate
docker compose up                 # → http://localhost:8000
```

테스트: `docker compose run --rm app php artisan test`

PHP 가 로컬에 있으면 `composer install && php artisan serve` 로도 된다.

## 구조

| 파일 | 역할 |
|---|---|
| `config/calendar.php` | 멤버 색 팔레트, 주 시작 요일 |
| `app/Models/Calendar.php` | 초대 코드 생성/정규화, 멤버 추가(색 배정)/나가기 |
| `app/Http/Middleware/EnsureHasCalendar.php` | 캘린더 없으면 시작 화면으로 |
| `app/Support/MonthGrid.php` | 월간 그리드 (여러 날 일정 펼치기) |
| `app/Http/Controllers/` | 가입·로그인 / 만들기·참가 / 달력·일정 CRUD / 설정 |
| `resources/views/calendar.blade.php` | 달력 화면 + 추가/수정 팝업 |
| `public/css/app.css` | 스타일 (빌드 도구 없음) |

배포는 Coolify (calendar.viram.dev) — [DEPLOY.md](DEPLOY.md).
