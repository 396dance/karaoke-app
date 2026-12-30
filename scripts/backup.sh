#!/bin/sh
# 本番のデータベースを backups/ に書き出す。14日より古いものは消す
# 使い方: サーバーの上で ./scripts/backup.sh
set -eu
umask 077
cd "$(dirname "$0")/.."
mkdir -p backups
file="backups/utamemo-$(date +%Y%m%d-%H%M%S).sql"

# 途中で失敗したものを、成功したバックアップと間違えないよう、終わってから名前を変える
trap 'rm -f "$file.tmp"' EXIT
docker compose exec -T mysql sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF -uroot "$MYSQL_DATABASE"' \
    > "$file.tmp"
gzip -c "$file.tmp" > "$file.gz"

find backups -name 'utamemo-*.sql.gz' -mtime +14 -delete
echo "バックアップしました: $file.gz"
