# うたメモ(カラオケ持ち歌管理アプリ)

カラオケで歌える曲と練習中の曲を管理するWebアプリ。

- 要件定義書: [docs/requirements.md](docs/requirements.md)
- 設計書: [docs/design.md](docs/design.md)

## 開発環境の動かし方

必要なもの: Docker Desktop(起動しておく)。コマンドは、すべてこのフォルダで実行する。

### 初めての1回だけ

1. 設定ファイルを作る。できた `.env` を開き、`change-me` を好きな英数字に変える(`.env` は GitHub に上げない)

   ```bash
   cp .env.example .env
   ```

2. Symfony の部品を入れる

   ```bash
   docker compose run --rm php composer install
   ```

### ふだん使うコマンド

| やりたいこと | コマンド |
|---|---|
| 起動する | `docker compose up -d` |
| 止める | `docker compose stop` |
| 動いているか見る | `docker compose ps` |
| 記録(ログ)を見る | `docker compose logs -f`(`control + C` で抜ける) |
| Docker の設定を変えたあとに起動する | `docker compose up -d --build` |

起動したら http://localhost:8080 を開く。初回は画面の準備に1分ほどかかることがある。

注意: `docker compose down -v` は、データベースの中身も消える。
