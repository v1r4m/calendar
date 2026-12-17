# 배포 가이드

- **Coolify** (현재): 아래 「Coolify 배포」 — 루트 `Dockerfile` 하나로 빌드, 데이터는 storage 볼륨 하나.
- **EC2 + eta-caddy** (예전): 그 아래 — `compose.prod.yaml` + `deploy.sh`.

---

## Coolify 배포 (http://43.203.176.128:8000)

루트 `Dockerfile` = php-fpm + Caddy 단일 컨테이너. 코드·vendor 는 이미지에 굽고,
시작 시 `docker/coolify/entrypoint.sh` 가 디렉터리 준비 · APP_KEY · 마이그레이션 · 캐시를 자동 수행한다.

1. New Resource → GitHub 레포 `v1r4m/calendar`, 브랜치 `laravel`, **Build Pack: Dockerfile**
2. **Ports Exposes: `80`**, Domain: `https://calendar.viram.dev`
3. **Persistent Storage → Volume, Destination: `/var/www/html/storage`** (필수)
   SQLite(`storage/database/database.sqlite`)와 자동 생성된 APP_KEY(`storage/database/app.key`)가 여기 들어간다.
   안 걸면 재배포마다 가입한 계정·일정이 날아간다.
4. 환경변수: `APP_URL=https://calendar.viram.dev` 만 있으면 된다. 나머지는 이미지 기본값
   (`APP_ENV=production`, sqlite, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `LOG_CHANNEL=stderr` …).
   `APP_KEY` 를 직접 넣으면 그 값을 쓰고, 없으면 볼륨의 app.key 를 쓴다.
5. DNS: `calendar` A 레코드 → Coolify 서버 IP `43.203.176.128`

비밀번호 분실: Coolify 리소스의 Terminal 에서 `runuser -u www-data -- php artisan user:password someone@example.com`.
백업: 볼륨의 `database/database.sqlite` 를 복사.

---

# EC2 + eta-caddy 배포 (예전)

이 EC2엔 **`eta-caddy` 가 80/443 을 점유한 공용 리버스 프록시**로 돌고 있다.
우리 스택은 호스트 포트를 열지 않고 eta-caddy 와 같은 네트워크에 붙는다.

```
eta-caddy (443, TLS)  →  calendar:5000 (web, Caddy)  →  app:9000 (php-fpm)
```

예전 Flask 버전과 **같은 별칭/포트(`calendar:5000`)** 라서 eta-caddy 의 Caddyfile 은 건드릴 필요 없다.
DB 는 SQLite 파일 하나(`database/database.sqlite`), 호스트 바인드마운트라 백업이 쉽다.

---

## 1. Flask 버전에서 넘어올 때 (최초 1회)

```bash
cd ~/calendar
docker compose -f docker-compose.prod.yml down     # 예전 Flask 컨테이너 정리 (파일이 아직 있으면)
mv .env .env.flask.bak                             # 예전 설정은 백업만 (새 앱에선 안 씀)
git pull                                            # 브랜치 머지 후
cp .env.production.example .env
nano .env
#  - PROXY_NETWORK=eta_default
./deploy.sh
```

배포 후 https://calendar.viram.dev 에서 회원가입 → 캘린더 만들기 → 설정에서 초대 링크를 상대에게 보낸다.

예전 `credentials.json`, `token.json`, `categories.json` 은 더 이상 안 쓴다. 지워도 된다.

새로 설치하는 경우엔 `git clone` 후 `.env` 만 만들고 `./deploy.sh`.
(Caddyfile 에 `calendar.viram.dev { reverse_proxy calendar:5000 }` 블록이 없다면 추가 — 아래 트러블슈팅 참고)

## 2. 이후 업데이트

```bash
./deploy.sh
```
`git pull → build → composer install → (APP_KEY) → migrate → optimize → up`.

## 3. 비밀번호를 잊었을 때

메일 발송이 없어서 서버에서 직접 바꾼다 (입력은 화면에 안 보임, 그 사람의 기존 자동로그인은 풀린다):

```bash
docker compose -f compose.prod.yaml run --rm app php artisan user:password someone@example.com
```

평소 비밀번호 변경은 앱의 설정 화면에서 한다.

## 4. 백업

```bash
cp database/database.sqlite ~/backups/calendar-$(date +%F).sqlite
```

---

## 운영 메모 / 트러블슈팅

- 로그: `docker compose -f compose.prod.yaml logs -f`
- 500 에러가 나면 대부분 권한 문제 → `deploy.sh` 를 일반 사용자로 실행했는지, `sudo chown -R $(id -u):$(id -g) .`

### `external network ... not found`
`.env` 의 `PROXY_NETWORK` 가 eta-caddy 의 실제 네트워크와 다름:
```bash
docker inspect eta-caddy-1 --format '{{range $k,$v := .NetworkSettings.Networks}}{{$k}} {{end}}'
```

### 502 Bad Gateway
eta-caddy 가 `calendar` 를 못 찾음 — 예전 Flask 컨테이너가 같은 별칭을 잡고 있거나 web 이 안 떠 있음:
```bash
docker network inspect eta_default --format '{{range .Containers}}{{.Name}} {{end}}'
# eta-caddy-1 과 calendar-web-1 이 보여야 함
```

### ERR_SSL_PROTOCOL_ERROR (인증서 없음)
Caddyfile 블록이 실행 중인 Caddy 에 안 올라간 것. `caddy reload` 가 `config is unchanged` 라고
거짓 보고하는 경우가 있다 → 강제 재시작:
```bash
sudo docker restart eta-caddy-1
```
