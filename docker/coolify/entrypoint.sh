#!/bin/sh
# 컨테이너 시작 시 준비 작업 후 php-fpm + Caddy 기동.
# storage 는 영구 볼륨이라 첫 기동 땐 비어 있다 → 필요한 디렉터리/DB 파일을 만든다.
set -e
cd /var/www/html

mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs storage/database

# APP_KEY 를 환경변수로 안 주면 한 번 만들어 볼륨에 보관 (재배포해도 세션·자동로그인 유지)
if [ -z "$APP_KEY" ]; then
    [ -f storage/database/app.key ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/database/app.key
    export APP_KEY="$(cat storage/database/app.key)"
fi

[ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"
chown -R www-data:www-data storage bootstrap/cache

# artisan 은 fpm 워커와 같은 www-data 로 (root 로 만든 캐시/DB 파일 권한 문제 방지)
as_www() { runuser -u www-data -- env HOME=/tmp APP_KEY="$APP_KEY" "$@"; }

as_www php artisan migrate --force
as_www php artisan optimize

php-fpm -D
exec caddy run --config /etc/caddy/Caddyfile --adapter caddyfile
