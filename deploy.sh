#!/usr/bin/env bash
# calendar 배포 스크립트 (EC2에서 실행). pull → build → install → migrate → up.
# 공용 프록시 eta-caddy 뒤에 붙는다 (calendar:5000). 자세한 건 DEPLOY.md.
set -euo pipefail
cd "$(dirname "$0")"

COMPOSE="docker compose -f compose.prod.yaml"

if [ ! -f .env ]; then
    echo "✗ .env 가 없습니다. 'cp .env.production.example .env' 후 값을 채우세요." >&2
    exit 1
fi

# 컨테이너를 "실제 사용자" uid/gid 로 실행한다.
# root(0)로 띄우면 php-fpm 워커가 www-data 로 강등되어 storage/DB 에 못 쓴다(500).
# sudo 로 실행해도 SUDO_UID 로 원래 사용자를 잡는다.
export APP_UID="${SUDO_UID:-$(id -u)}"
export APP_GID="${SUDO_GID:-$(id -g)}"

if [ "$APP_UID" = "0" ]; then
    echo "⚠ 컨테이너가 root(uid 0)로 실행됩니다 — storage/DB 쓰기 권한 오류(500)가 날 수 있어요." >&2
fi

if [ ! -w . ] || { [ -d database ] && [ ! -w database ]; }; then
    echo "✗ 프로젝트 디렉터리에 쓰기 권한이 없습니다. 아래 실행 후 다시 시도하세요:" >&2
    echo "    sudo chown -R ${APP_UID}:${APP_GID} ." >&2
    exit 1
fi

echo "▶ 코드 가져오기"
git pull --ff-only

echo "▶ 이미지 빌드"
$COMPOSE build

echo "▶ PHP 의존성 설치"
$COMPOSE run --rm app composer install --no-dev --optimize-autoloader --no-interaction

if ! grep -qE '^APP_KEY=base64:' .env; then
    echo "▶ APP_KEY 생성"
    $COMPOSE run --rm app php artisan key:generate --force
fi

# SQLite 파일 보장 (git에는 안 올라가므로 최초 배포 시 없음)
[ -f database/database.sqlite ] || { touch database/database.sqlite; echo "  ↳ database/database.sqlite 생성"; }

echo "▶ DB 마이그레이션"
$COMPOSE run --rm app php artisan migrate --force

echo "▶ 설정/라우트/뷰 캐시"
$COMPOSE run --rm app php artisan optimize

echo "▶ 서비스 기동"
# --remove-orphans: 예전 Flask 컨테이너(calendar 서비스)가 남아 있으면 정리
$COMPOSE up -d --remove-orphans

echo "✅ 배포 완료 → https://calendar.viram.dev"
