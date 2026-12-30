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

| 場所 | 文書 | 書いてあること |
|---|---|---|
| `docs/requirements.md` | 要件定義書 | 目的、機能、範囲、フェーズ、運用の期間と費用 |
| `docs/design.md` | 設計書 | システム構成、テーブル、画面、API、エラー、セキュリティ |
| `docs/bolt-prompt.md` | Bolt への依頼文 | 最初の画面を Bolt(画面を作るAIツール)で作ったときの依頼文。今の画面の仕様は設計書を見る |
| `docs/development.md` | 開発の決まり | 進め方、コードの決まり、Git、プッシュ前の確認 |
| `docs/deploy.md` | 公開の手順書 | サーバーの準備、公開、更新、バックアップ、やめるときの手順 |
| `docs/knowledge.md` | 開発の観点 | 要件定義、設計、レビューで確認するチェックリスト。次のアプリでも使う |
| `README.md` | 開発環境の使い方 | 起動、テスト、画面のチェックなどのコマンド |

`docs/` に文書を足したら、この表にも足す。

開発の決まりは、次の行で自動で読み込む。

@docs/development.md
