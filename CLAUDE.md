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

| 文書 | 場所 |
|---|---|
| 要件定義書(機能、範囲、フェーズ) | `docs/requirements.md` |
| 設計書(テーブル、画面、API、セキュリティ) | `docs/design.md` |
| 開発環境の使い方とコマンド | `README.md` |
| 開発の決まり(進め方、コード、Git、プッシュ前の確認) | `docs/development.md` |
| 公開の手順書(本番環境) | `docs/deploy.md` |
| 開発の観点(要件定義、設計、レビュー) | `docs/knowledge.md` |

開発の決まりは、次の行で自動で読み込む。

@docs/development.md
