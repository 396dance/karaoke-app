# うたメモ(カラオケ持ち歌管理アプリ)

カラオケで歌える曲と練習中の曲を管理するWebアプリ。

- 要件定義書: [docs/requirements.md](docs/requirements.md)
- 設計書: [docs/design.md](docs/design.md)
- 公開の手順書: [docs/deploy.md](docs/deploy.md)
- 開発の決まり: [docs/development.md](docs/development.md)

## 開発環境の動かし方

必要なもの: Docker Desktop(起動しておく)。コマンドは、すべてこのフォルダで実行する。PHP や npm は、PCに直接入れずコンテナの中で動かす。

### 初めての1回だけ

1. 設定ファイルを作る。できた `.env` を開き、`change-me` を好きな英数字に変える(`.env` は GitHub に上げない)

   ```bash
   cp .env.example .env
   ```

2. Symfony の部品を入れる

   ```bash
   docker compose run --rm php composer install
   ```

3. 起動する

   ```bash
   docker compose up -d
   ```

4. データベースにテーブルを作る

   ```bash
   docker compose exec php php bin/console doctrine:migrations:migrate
   ```

5. 自分のアカウントを作る(名前、メールアドレス、パスワードを順番に聞かれる)

   ```bash
   docker compose exec php php bin/console app:create-member
   ```

### ふだん使うコマンド

| やりたいこと | コマンド |
|---|---|
| 起動する | `docker compose up -d` |
| 止める | `docker compose stop` |
| 動いているか見る | `docker compose ps` |
| 記録(ログ)を見る | `docker compose logs -f`(`control + C` で抜ける) |
| Docker の設定を変えたあとに起動する | `docker compose up -d --build` |
| 画面の型チェック | `docker compose exec node npm run typecheck` |
| 画面の書き方チェック | `docker compose exec node npm run lint` |
| テーブル変更のファイルを作る | `docker compose exec php php bin/console doctrine:migrations:diff` |
| テーブルの変更を取り込む(プルしたあとなど) | `docker compose exec php php bin/console doctrine:migrations:migrate` |

起動したら http://localhost:8080 を開く。初回は画面の準備に1分ほどかかることがある。

注意: `docker compose down -v` は、データベースの中身も消えるので実行しない。

### 自動テスト

テスト用の別のデータベースを使うので、自分のデータは消えない。

1. テスト用のテーブルを作る(初めての1回と、テーブルを変えたとき)

   ```bash
   docker compose exec -e APP_ENV=test php php bin/console doctrine:migrations:migrate --no-interaction
   ```

2. テストを動かす。最後に `OK` と出れば成功

   ```bash
   docker compose exec php php bin/phpunit
   ```

   一部のテストだけ動かすときは、うしろに `--filter` を付ける(例: `--filter SongTest`)。
