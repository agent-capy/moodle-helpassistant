# 開発チケット一覧（v1.0）

最終更新日: 2026-04-18（Epic 2 完了反映、Sprint 4 統合テスト着手）
対象: `SPECIFICATION.md` / `IMPLEMENTATION_TASKS.md`
方針: **Epic 1/2 は完了、Epic 3（統合・運用）を優先して進行。**

## 現状メモ（2026-04-18）
- 表示不具合の主要因は `is_display_allowed()` 相当の表示判定ロジック（現在は `hook_callbacks::inject()` 内で条件をインライン評価）だった。
- `local/helpassistant/db/hooks.php` は Moodle 5.0 仕様に合わせた名前空間参照で登録済み（先頭 `\\` 付き）。
- フックは 2 系統を登録済み。
  - `\\core\\hook\\output\\before_standard_footer_html`（Moodle 4.4〜5.0）
  - `\\core\\hook\\output\\before_footer_html_generation`（Moodle 5.1+）
- 複数プラグイン同居時の順序影響を減らすため、フック優先度 `priority: 100` を設定済み。
- デバッグモード (`local_helpassistant/debugmode`) は管理者向けの表示強制とデバッグバッジ表示に利用。
- local プラグイン版数は `2026041606`。
- AI placement 側で API 境界の capability 強制を実装済み（`local/helpassistant:useassistant`）。
- AI placement の action/provider 判定ロジックを `action_resolver` に統合済み。
- エラー分類を拡張し、`policy_required` を含む切り分け可能な `error_type` を返却可能にした。
- `send_message` は AI policy 未同意時に `policy_required` を返し、実行をブロックする。
- 管理者 + debugmode のときのみ `debug_diagnostics` を返す仕様に制限済み。
- AI placement プラグイン版数は `2026041603`。

## 受け入れ確認チェック（A/B/C/D）
- [ ] 権限なしユーザーは `aiplacement_helpassistant_*` API を呼び出せない。
- [ ] `provider_not_configured` を再現し、管理者 debugmode で診断表示を確認する。
- [ ] 一般ユーザーには `debug_diagnostics` が返らない。
- [ ] AI policy 未同意で `policy_required` が返る。
- [ ] policy 同意後に同一操作が成功する。
- [ ] 既存レスポンス互換（`session_id/reply/success/error_type/error_message`）が維持される。

---

## 運用ルール
- 優先度: P0（必須）/ P1（重要）/ P2（改善）
- 見積単位: 人日（d）
- ステータス: TODO / **DONE**
- 完了条件: 各チケットのDoD（Definition of Done）を満たすこと

---

## Epic 1: AI placement基盤（先行実装）✅ **全チケット DONE**

### T1. placementプラグイン骨格作成 ✅ DONE
- **唒先度**: P0
- **見積**: 1.0d
- **依存**: なし
- **概要**: `ai/placement/helpassistant` の基本構成を作成し、Moodle 5.1で認識可能にする。
- **実装済みファイル**:
  - `version.php`, `settings.php`, `lang/en/`, `db/install.xml`, `db/upgrade.php`, `db/tasks.php`
  - classes ディレクトリをプラグインルート配下に移動済み
- **DoD**:
  - プラグインが管理画面に表示され、インストール成功。
  - 言語文字列が欠落せず表示される。

### T2. AI provider接続アダプタ実装（OpenAI初期想定） ✅ DONE
- **唒先度**: P0
- **見積**: 2.0d
- **依存**: T1
- **概要**: Moodle AI provider機構を介してLLM呼び出しできるアダプタを実装。
- **実装済みファイル**:
  - `classes/ai_client.php` — `core_ai\manager` 経由の呼び出しラッパー
  - `classes/ai_error.php` — エラー種別定数＋HTTPステータス分類
  - `classes/ai_response.php` — 成功/失敗の値オブジェクト
  - `settings.php` に temperature / maxtokens 追加
- **DoD**:
  - 正常系で応答取得できる。
  - 代表異常系が期待フォーマットで返る。

### T3. コンテキスト組み立てエンジン実装 ✅ DONE
- **唒先度**: P0
- **見積**: 2.5d
- **依存**: T2
- **概要**: 必須固定項目 + 任意項目ON/OFFに応じた送信ペイロード生成。
- **実装済みファイル**:
  - `classes/context_builder.php` — 必須・任意項目組み立て、サニタイズ、トリミング
  - `classes/manager.php` — context_builder 利用に全面更新
  - `settings.php` — 任意項目6種 ON/OFF チェックボックス追加
- **DoD**:
  - 設定変更が送信ペイロードに反映される。
  - 上限超過時に安全に縮約される。

### T4. 会話セッション永続化（DB） ✅ DONE
- **唒先度**: P0
- **見積**: 2.0d
- **依存**: T1
- **概要**: セッション/メッセージ/メタデータの保存基盤を実装。
- **実装済みファイル**:
  - `db/install.xml` — session / message テーブル定義
  - `classes/session_service.php` — 保存・復元・終了・集計
  - `classes/session_status.php` — ステータス定数
- **DoD**:
  - 1セッション複数ターンの保存・復元が成立。
  - 集計値が一貫して記録される。

### T5. チャットAPI（送信/履歴/終了） ✅ DONE
- **唒先度**: P0
- **見積**: 2.0d
- **依存**: T2, T3, T4
- **概要**: local UIが利用するAPIを提供。
- **実装済みファイル**:
  - `db/services.php` — Web service関数定義
  - `classes/external/send_message.php` — session_id=0で自動セッション作成
  - `classes/external/get_history.php` — 削除済めっせージ除外、時系列順
  - `classes/external/end_session.php` — resolved/unresolved/not-stated + summary
- **DoD**:
  - API単体でE2Eの会話サイクルが成立。
  - 失敗時レスポンス仕様が統一される。

### T6. 会話本文削除とログ ✅ DONE
- **唒先度**: P0
- **見積**: 1.5d
- **依存**: T4, T5
- **概要**: 手動終了時削除 + 24h経過削除 + メタ保持 + 監査ログ。
- **実装済みファイル**:
  - `session_service::close_session()` — 明示終了時本文削除
  - `task/cleanup_expired_sessions.php` — 24h待機セッションを一括期限切れ
  - `classes/event/session_closed.php` / `session_expired.php` — Moodleログストアイベント
- **DoD**:
  - 明示終了で即時本文削除される。
  - 24h経過で自動削除される。
  - 指定メタデータが残る。

### T7. placement単体テスト整備 ✅ DONE
- **唒先度**: P0
- **見積**: 2.0d
- **依存**: T3, T4, T5, T6
- **概要**: 主要ユースケースと失敗系を自動テスト化。
- **実装済みファイル**:
  - `tests/context_builder_test.php` — 20テスト（必須・任意・サニタイズ・トリミング）
  - `tests/session_service_test.php` — 12テスト（ライフサイクル・削除ポリシー・集計）
  - `tests/ai_error_test.php` — 16テスト（HTTP分類・ai_response全残标）
  - `phpunit.xml` — テストスイート定義
- **DoD**:
  - 主要ACを網羅するテストがCIで通過。

---

## Epic 2: local UI/管理（placement安定後）✅ **完了**

### T8. localプラグイン骨格 + capability ✅ DONE
- **優先度**: P1
- **見積**: 1.0d
- **依存**: Epic 1完了✅
- **実装済みファイル**:
  - `local/helpassistant/version.php`
  - `local/helpassistant/lang/en/local_helpassistant.php`
  - `local/helpassistant/db/access.php`（`local/helpassistant:useassistant`）
  - `local/helpassistant/settings.php`
- **DoD**: `local_helpassistant:useassistant` を含む初期構成が成立。

### T9. 表示制御 + 起動アイコン ✅ DONE
- **優先度**: P1
- **見積**: 1.5d
- **依存**: T8
- **実装済みファイル**:
  - `local/helpassistant/db/hooks.php`
  - `local/helpassistant/classes/hook_callbacks.php`
  - `local/helpassistant/templates/launcher.mustache`
  - `local/helpassistant/styles.css`
- **DoD**: course/moduleかつ対象権限時のみ表示。

### T10. チャットUI実装 ✅ DONE
- **優先度**: P1
- **見積**: 2.5d
- **依存**: T9, T5
- **実装済みファイル**:
  - `local/helpassistant/templates/launcher.mustache`
  - `local/helpassistant/styles.css`
  - `local/helpassistant/classes/hook_callbacks.php`
  - `local/helpassistant/lang/en/local_helpassistant.php`
- **DoD**: 履歴表示・入力・送信・終了が実利用可能。

### T11. ページ遷移跨ぎ復元 ✅ DONE
- **優先度**: P1
- **見積**: 1.5d
- **依存**: T10, T5
- **実装済みファイル**:
  - `local/helpassistant/templates/launcher.mustache`
  - `local/helpassistant/lang/en/local_helpassistant.php`
- **DoD**: 遷移先で同一session_id履歴が復元される。

### T12. 管理者設定（コンテキストON/OFF） ✅ DONE
- **優先度**: P1
- **見積**: 1.5d
- **依存**: T8, T3
- **実装済みファイル**:
  - `local/helpassistant/settings.php`
  - `local/helpassistant/lang/en/local_helpassistant.php`
- **DoD**: 必須固定ON + 任意切替が管理UIで反映される。

### T13. 管理者メタデータ画面 ✅ DONE
- **優先度**: P1
- **見積**: 2.0d
- **依存**: T6, T8
- **実装済みファイル**:
  - `local/helpassistant/metadata.php`
  - `local/helpassistant/settings.php`
  - `local/helpassistant/lang/en/local_helpassistant.php`
- **DoD**: 指定メタデータ一覧と基本フィルタが利用可能。

---

## Epic 3: 統合・運用

### T14. 統合テスト ▶ IN PROGRESS
- **優先度**: P1
- **見積**: 2.0d
- **依存**: T7, T10, T11, T12, T13
- **DoD**: AC-1〜AC-8の統合確認が完了。

#### T14 実施順（2026-04-18 合意）
- [ ] 手順1: 受け入れ確認チェック（A/B/C/D）6項目を先に実施
- [ ] 手順2: AC-1〜AC-8 を実環境で順次検証
- [ ] 手順3: NG項目は再現手順・暫定回避策・恒久対策案を記録
- [ ] 手順4: T14 完了判定を更新（DONE / 継続）

#### T14 実施結果記録欄

補足: `ai/placement/helpassistant/tests/send_message_external_test.php` により、API 境界の回帰確認（権限拒否、`policy_required`、`provider_not_configured`、同意後成功、レスポンス基本契約）の自動テストを追加済み。UI 表示、ページ遷移、24 時間経過削除は引き続き実環境確認が必要。

| ID | 観点 | 状態 | メモ |
|---|---|---|---|
| T14-A1 | 権限なしユーザーは `aiplacement_helpassistant_*` API を呼び出せない | TODO |  |
| T14-A2 | `provider_not_configured` を再現し、管理者 debugmode で診断表示を確認する | TODO |  |
| T14-B1 | 一般ユーザーには `debug_diagnostics` が返らない | TODO |  |
| T14-B2 | AI policy 未同意で `policy_required` が返る | TODO |  |
| T14-B3 | policy 同意後に同一操作が成功する | TODO |  |
| T14-B4 | 既存レスポンス互換が維持される | TODO |  |
| T14-AC1 | 教師相当ユーザーにのみ対象画面でアイコンが表示される | TODO |  |
| T14-AC2 | チャット送受信が成立する | TODO |  |
| T14-AC3 | ページ遷移後に同一セッションの会話が復元される | TODO |  |
| T14-AC4 | 管理者が任意コンテキストを ON/OFF できる | TODO |  |
| T14-AC5 | 必須項目は OFF 不可 | TODO |  |
| T14-AC6 | セッション終了時に本文が削除される | TODO |  |
| T14-AC7 | 未終了本文が 24 時間で削除される | TODO |  |
| T14-AC8 | 指定メタデータが管理者画面で参照できる | TODO |  |

### T15. セキュリティ/性能チューニング
- **優先度**: P1
- **見積**: 2.0d
- **依存**: T14
- **DoD**: トークン上限制御、再試行、レート制限の妥当性確認。

#### T15 着手条件
- T14 の NG 項目が出揃い、修正対象の優先順位が確定している
- A-7-4 の性能確認を実施できる Moodle 環境が用意されている
- セキュリティ観点の確認対象が API/UI/設定の 3 面で切り分けられている

### T16. リリース準備（運用手順/既知課題）
- **優先度**: P2
- **見積**: 1.0d
- **依存**: T15
- **DoD**: 導入手順・設定例・制約事項のドキュメント化。

#### T16 成果物
- README の導入手順、設定例、権限設定例
- 既知課題一覧と暫定回避策
- 受け入れテスト結果を踏まえたリリース判定メモ

---

## スプリント進捗

### Sprint 1 ✅ 完了
- 対象: **T1, T2, T3**
- ゴール: provider接続とコンテキスト組み立て成立

### Sprint 2 ✅ 完了
- 対象: **T4, T5**
- ゴール: 会話APIでE2E成立

### Sprint 3 ✅ 完了
- 対象: **T6, T7**
- ゴール: 削除ポリシー実装とテスト完了、Epic 1完了判定

### Sprint 4 ▶ 進行中
- 対象: **T14**
- ゴール: 統合テスト（AC-1〜AC-8）

---

## 受け入れ基準マッピング
- AC-1: T9
- AC-2: T5, T10
- AC-3: T11
- AC-4: T12
- AC-5: T12, T3
- AC-6: T6
- AC-7: T6
- AC-8: T13

