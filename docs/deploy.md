# 公開の手順書: うたメモ

サーバー(AWS Lightsail)でうたメモを動かすときの手順。決めたことの理由は[要件定義書](requirements.md)の1.6を見る。

コマンドは、とくに書いていなければ、サーバーの上の `karaoke-app` フォルダで実行する。

## 1. しくみ

`compose.prod.yaml` で、4つのコンテナを動かす。

| コンテナ | 役割 | 開発環境との違い |
|---|---|---|
| web | nginx。画面のファイルを返すか、API に渡す | Vue の画面を、作り終えたファイルとしてイメージの中に入れてある |
| php | Symfony(API) | プログラムをイメージの中に入れてある |
| mysql | データベース | メモリを節約する設定。外からはつなげない |
| certbot | HTTPS の証明書を取り、自動で新しくする | 本番だけで使う |

開発環境では、PCのフォルダをコンテナにつなぐので、保存するとすぐ反映される。本番では、プログラムをイメージに入れるので、変えるときはイメージを作り直す。サーバーの上で動くものが、いつもはっきりする。

## 2. サーバーを用意する

1. Lightsail でインスタンス(サーバー)を作る
   - リージョン: 東京
   - OS: Ubuntu 24.04 LTS(OS のみ)
   - プラン: メモリ1GB(月7ドル)
2. 固定IP(静的IP)を作り、インスタンスに付ける
3. ファイアウォールで HTTP(80)と HTTPS(443)を許可する。80 は証明書を取るときに使うので、閉じない
4. SSH でつなぎ、メモリが足りないときに使う場所(スワップ)を2GB作る。イメージを作るときに必要

   ```bash
   sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
   echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
   ```

5. Docker を入れる。[公式の手順](https://docs.docker.com/engine/install/ubuntu/)に沿う。入れたら、自分のユーザーで使えるようにして、つなぎ直す

   ```bash
   sudo usermod -aG docker $USER
   ```

## 3. アプリを置く(初めての1回だけ)

1. プログラムを取ってくる

   ```bash
   git clone https://github.com/396dance/karaoke-app.git && cd karaoke-app
   ```

2. 設定ファイルを作る。パスワードはランダムな文字で自動で入る

   ```bash
   cp .env.prod.example .env && chmod 600 .env
   for name in APP_SECRET MYSQL_PASSWORD MYSQL_ROOT_PASSWORD; do sed -i "s/^$name=.*/$name=$(openssl rand -hex 24)/" .env; done
   ```

3. `.env` を開き、`SERVER_ADDRESS=` のうしろに固定IPを書く

   ```bash
   nano .env
   ```

4. イメージを作って起動する(数分かかる)

   ```bash
   docker compose up -d --build
   ```

5. テーブルと、自分のアカウントを作る

   ```bash
   docker compose exec php php bin/console doctrine:migrations:migrate
   docker compose exec php php bin/console app:create-member
   ```

6. 1〜2分待ってから、`https://固定IP` を開く。開けないときは証明書の記録を見る

   ```bash
   docker compose logs certbot
   ```

## 4. 新しい版に入れ替える

`main` にマージしたあとに行う。数秒から数十秒、使えない時間がある。

```bash
./scripts/backup.sh
git pull
docker compose up -d --build
docker compose exec php php bin/console doctrine:migrations:migrate
docker image prune -f
```

## 5. バックアップ

- 今すぐ取る: `./scripts/backup.sh`。`backups/` に保存し、14日より古いものは消す
- 毎日自動で取る(午前4時。サーバーの時計は UTC なので19時と書く)

  ```bash
  (crontab -l 2>/dev/null; echo "0 19 * * * cd $HOME/karaoke-app && ./scripts/backup.sh >> backups/backup.log 2>&1") | crontab -
  mkdir -p backups
  ```

- サーバーが壊れると `backups/` も消えるので、ときどき自分の Mac にもコピーする。会員の名前とメールアドレスが入っているので、GitHub などには上げない
- 元に戻す(今のデータは、バックアップの内容に置き換わる)

  ```bash
  gunzip -c backups/ファイル名.sql.gz | docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot "$MYSQL_DATABASE"'
  ```

## 6. ふだんの確認

| 見たいこと | コマンド |
|---|---|
| 動いているか | `docker compose ps` |
| 記録(ログ) | `docker compose logs --tail 100` |
| メモリの使用量 | `docker stats --no-stream` |
| ディスクの空き | `df -h /` |

## 7. やめるとき

サーバーを停止するだけでは料金が続く。バックアップを Mac にコピーしてから、次をすべて削除する。

1. インスタンス
2. 固定IP
3. スナップショット(自動のものも含む)

次の月の請求で、料金が止まったことを確認する。
