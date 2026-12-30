# うたメモ(karaoke-app)

カラオケの持ち歌を管理するWebアプリ。個人の学習を兼ねて、要件定義から公開と運用までを、AIと一緒に一通り行うプロジェクト。

## 全体の構成
| 場所 | 中身 |
|---|---|
| `backend/` | API(Symfony) |
| `frontend/` | 画面(Vue、TypeScript) |
| `docker/`、`compose.yaml` | 開発環境(Docker)。データベースは MySQL |
| `compose.prod.yaml`、`scripts/` | 本番環境 |
| `docs/` | 文書 |

## 文書
細かい内容はここに書かず、次の文書を正とする。作業に関係するものを、始める前に読む。

| 知りたいこと | 文書 |
|---|---|
| 何を作るか(機能、範囲、フェーズ) | `docs/requirements.md` |
| どう作るか(テーブル、画面、API、セキュリティ) | `docs/design.md` |
| 開発環境の使い方 | `README.md` |
| 本番環境と公開の手順 | `docs/deploy.md` |
| 要件定義、設計、レビューで確認する観点 | `docs/knowledge.md` |

文書とコードが食い違うときは、勝手にどちらかに合わせず、確認を取る。

## 進め方
- 開発者はAI駆動開発の初心者。日本語で答え、専門用語は初めて出るときに短く説明する
- 工程や機能ごとに区切り、確認を取ってから次に進む
- 判断が必要なときは、選択肢、おすすめ、理由を示す
- 費用がかかる操作や、元に戻せない操作は、実行する前に知らせて確認を取る

## コマンド
このフォルダで、Docker Desktop を起動してから実行する。PHP や npm は、PCに直接入れずコンテナの中で動かす。

| やること | コマンド |
|---|---|
| 起動 | `docker compose up -d`(http://localhost:8080 で開く) |
| APIのテスト | `docker compose exec php php bin/phpunit` |
| 一部のテストだけ | `docker compose exec php php bin/phpunit --filter SongTest` |
| 画面の型チェック | `docker compose exec node npm run typecheck` |
| 画面の書き方チェック | `docker compose exec node npm run lint` |
| テーブル変更のファイルを作る | `docker compose exec php php bin/console doctrine:migrations:diff` |
| テーブルの変更を反映 | `docker compose exec php php bin/console doctrine:migrations:migrate` |

- テーブルを変えたら、テスト用のデータベースにも反映する(README の「自動テスト」)
- `docker compose down -v` は実行しない。データベースの中身が消える

## コードの決まり
設計書の決まりに加えて、次を守る。

- 曲を探すときは、`SongRepository` の `ofMember()` から始める(他の会員の曲が混ざらないように)
- 曲の登録、更新、削除は `SongBook` を通す(同時に操作されても食い違わないように、ロックしている)
- 曲を扱う API を足したら、他の会員の曲に触れないことを確かめるテストも書く
- すでに `main` に入ったマイグレーション(テーブル変更のファイル)は書き換えず、新しく作る
- 画面から API を呼ぶときは、`frontend/src/api/` の関数を使う。画面の中で直接 `fetch` しない
- コメントとコミットメッセージは日本語で書く
- テストや例に使う会員の名前とメールアドレスは、架空のものにする

## 変更を終える前に
1. API を変えたらテスト、画面を変えたら型チェックと書き方チェックを通す
2. 仕様や設計が変わったら、`docs/` の文書も直し、版、更新日、変更履歴を更新する
3. 使い方が変わったら `README.md`、本番に関わるなら `docs/deploy.md` も直す

## Git
- `main` に直接プッシュしない。作業ブランチからプルリクエストを出す
- コードの変更は、Claude がレビューしてからマージする。文書だけの変更は、中身を確認済みならレビューを省略してよい
- マージは開発者本人が行う
- コミットのメールアドレスは、GitHub の非公開用アドレス(`@users.noreply.github.com`)にする

### プッシュの前に毎回すること
このリポジトリは公開されている。プッシュするファイルと変更内容を確認し、次のものがないかを初心者向けの言葉で報告する。あれば、プッシュを止めて取り除き方を説明する。
- パスワード、APIキー、トークン、秘密鍵、AWS の認証情報
- `.env`、データベースやサーバーの接続情報
- 本物の個人情報(名前、メールアドレスなど)
- データベースのバックアップ(`.sql` など)、ログ
- PCの情報(`.DS_Store`、ユーザー名の入ったパス)
- `vendor/`、`node_modules/`
