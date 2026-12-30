#!/bin/sh
# HTTPS の証明書を nginx に渡す。nginx が起動する前に1回動く
# 証明書がまだないときは、HTTPS の設定を外して、HTTP だけで起動する(証明書を取る確認に答えるため)
# そのあとは1分ごとに調べ、証明書が届いたとき、新しくなったときに、自動で読み込み直す
set -eu

live=/etc/letsencrypt/live/utamemo
tls=/etc/nginx/tls
conf=/etc/nginx/conf.d/https.conf
mkdir -p "$tls"

# 新しい証明書があればコピーして 0(成功)、なければ 1 を返す
copy_if_new() {
    [ -s "$live/fullchain.pem" ] && [ -s "$live/privkey.pem" ] || return 1
    cmp -s "$live/fullchain.pem" "$tls/fullchain.pem" && return 1
    cp "$live/privkey.pem" "$tls/privkey.pem"
    cp "$live/fullchain.pem" "$tls/fullchain.pem"
}

copy_if_new || true
if [ ! -s "$tls/fullchain.pem" ]; then
    mv "$conf" "$conf.off"
fi

(while sleep "${TLS_CHECK_SECONDS:-60}"; do
    if copy_if_new; then
        [ ! -f "$conf.off" ] || mv "$conf.off" "$conf"
        nginx -s reload
    fi
done) &
