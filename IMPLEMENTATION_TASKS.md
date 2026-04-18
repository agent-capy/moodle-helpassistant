# 実装タスク分解（仕様 v1.0 対応）

最終更新日: 2026-04-18（Epic 1/2 完了、Epic 3 着手）
対象仕様: `SPECIFICATION.md`
開発方針: **Epic 1（AI placement）とEpic 2（local UI/管理）は実装完了。現在はEpic 3（統合・運用）を段階的に進める。**

---

## 0. 全体方針（実装順）

1. **Phase A: AI placementプラグイン（先行）**
   - LLM呼び出し、コンテキスト構築、トークン計測、会話永続化APIを先に成立させる。
2. **Phase B: localプラグイン（後続）**
   - UI表示、権限表示制御、ページ遷移跨ぎのUX、管理画面を実装する。
3. **Phase C: 統合・運用**
   - 24時間削除タスク、監査/メタデータ画面、性能・セキュリティ調整を仕上げる。

---

## 1. Phase A（AI placementプラグイン先行）

## A-1. プラグイン骨格作成 ✅
- [x] A-1-1: `ai/placement/helpassistant` 配下にプラグイン基本ファイル作成
- [x] A-1-2: `version.php`, `lang/`, `settings.php` の初期定義
- [x] A-1-3: `db/install.xml`（DBスキーマ）・`db/upgrade.php` 作成

**完了条件**
- プラグインがMoodle 5.1で認識・インストール可能。

## A-2. 設定・プロバイダ接続 ✅
- [x] A-2-1: OpenAIを初期想定とした設定項目（モデル、温度、上限トークン、タイムアウト） → `settings.php`
- [x] A-2-2: Moodle AI provider経由呼び出しのアダプタ実装 → `classes/ai_client.php`
- [x] A-2-3: エラー分類（認証、レート制限、一時障害、入力不備） → `classes/ai_error.php`, `classes/ai_response.php`

**完了条件**
- テスト用入力で正常応答/異常応答を識別して返せる。

## A-3. コンテキストポリシー実装 ✅
- [x] A-3-1: 必須固定ON項目の組み立て → `context_builder.php`
  - URL / ページ種別 / 質問本文 / コース・モジュールID
- [x] A-3-2: 任意項目ON/OFFに応じたコンテキスト組み立て → `context_builder.php` + `settings.php`
   - タイトル / 主要テキスト(JSON) / 履歴 / ロール情報
- [x] A-3-3: サイズ制限とトリミング（`maxcontextchars`, `ctx_history_max`）

**完了条件**
- 設定のON/OFFに応じて送信ペイロードが変化し、上限を超えない。

## A-4. 会話セッション基盤（サーバ側） ✅
- [x] A-4-1: セッション/メッセージのデータモデル定義 → `db/install.xml`
- [x] A-4-2: 会話保存サービス（保存・復元・終了） → `session_service.php`
- [x] A-4-3: トークン使用量の記録（input/output/total） → `session_service.php`
- [x] A-4-4: セッション集計（やり取り回数、合計トークン） → `session_service.php`

**完了条件**
- 1セッションの開始〜複数ターン〜終了まで永続化・集計できる。

## A-5. API（後続UIから利用される内部/外部インターフェース） ✅
- [x] A-5-1: メッセージ送信API → `external/send_message.php`
- [x] A-5-2: 履歴取得API → `external/get_history.php`
- [x] A-5-3: セッション終了API（resolved/unresolved/not-stated） → `external/end_session.php`
- [x] A-5-4: エラー応答仕様の標準化 → `ai_error.php`, `ai_response.php`

**完了条件**
- localプラグイン未実装でもCLI/テスト呼び出しでAPI疎通確認可能。

## A-6. 保持・削除要件（本文削除とメタ保持） ✅
- [x] A-6-1: 明示終了時の本文削除処理 → `session_service::close_session()`
- [x] A-6-2: 24時間経過自動削除 scheduled task → `task/cleanup_expired_sessions.php`
- [x] A-6-3: 本文削除後のメタデータ保持 → `bodydeleted` フラグ、session 行保持
- [x] A-6-4: 削除実行ログ → `event/session_closed.php`, `event/session_expired.php`

**完了条件**
- 手動終了/時間経過の双方で本文削除され、メタデータのみ参照可能。

## A-7. 品質保証（placement単体） ✅（自動テスト部分）
- [x] A-7-1: ユニットテスト（コンテキスト組み立て・トークン集計） → `tests/context_builder_test.php`, `tests/session_service_test.php`
- [x] A-7-2: 失敗系テスト（エラー種別分類・ai_response値オブジェクト） → `tests/ai_error_test.php`
- [x] A-7-3: 削除ポリシーテスト → `tests/session_service_test.php`
- [ ] A-7-4: 性能確認（大きめコンテキスト時の応答）← 要Moodle環境

**ゲート（Phase A完了判定）** ✅
- API一式が安定し、セッション保持/削除要件を満たす。
- 自動テスト（T1〜T7）が実装済み。

---

## 2. Phase B（localプラグイン後続） ✅

## B-1. プラグイン骨格作成 ✅
- [x] B-1-1: `local/helpassistant` 基本構成作成
- [x] B-1-2: capability `local/helpassistant:useassistant` 定義
- [x] B-1-3: 言語文字列・基本設定

## B-2. 表示制御
- [x] B-2-1: course/moduleコンテキスト判定
- [x] B-2-2: capability判定による表示ON/OFF
- [x] B-2-3: 非対象画面で非表示確認（hook preflight 条件）

## B-3. チャットUI
- [x] B-3-1: 起動アイコン配置（メニューバー優先、代替位置フォールバック）
- [x] B-3-2: チャットパネル（履歴・入力・送信・終了）
- [x] B-3-3: 送信中/失敗時UI

## B-4. ページ遷移跨ぎ体験
- [x] B-4-1: session_id保持（localStorage）
- [x] B-4-2: 遷移先で履歴復元
- [x] B-4-3: 終了済み/期限切れセッションの終了導線

## B-5. 管理者設定画面
- [x] B-5-1: コンテキスト項目チェックボックス一覧
- [x] B-5-2: 必須項目の固定ON（UI上disabled）
- [x] B-5-3: デフォルト最大限ON

## B-6. 管理者メタデータ画面
- [x] B-6-1: 一覧表示（開始/終了/概要/解決可否/回数/トークン/ユーザ/コース）
- [x] B-6-2: 基本フィルタ（期間・ユーザ・コース・解決可否）

**ゲート（Phase B完了判定）** ✅
- 教師UIからplacement APIを利用して一連の利用体験が成立する。

---

## 3. Phase C（統合・運用）

## C-1. セキュリティ強化
- [ ] C-1-1: 送信データ最小化・マスキング見直し
- [ ] C-1-2: 権限チェックのサーバ側最終防衛
- [ ] C-1-3: CSRF/セッショントークン検証

## C-2. 運用強化
- [ ] C-2-1: 監視ログ整備
- [ ] C-2-2: 失敗時再試行・管理者向け障害ヒント
- [ ] C-2-3: レート制限（ユーザ/コース単位）

## C-3. リリース準備
- [ ] C-3-1: README/管理者向け導入手順
- [ ] C-3-2: 受け入れテスト実施（仕様の8基準）
- [ ] C-3-3: 既知課題・制約整理

---

## 4. 受け入れ基準トレーサビリティ

- [ ] AC-1 表示対象制御（教師のみ・course/moduleのみ） ← 実装済み（T9）、統合テスト待ち
- [ ] AC-2 チャット送受信成立 ← 実装済み（T5/T10）、統合テスト待ち
- [ ] AC-3 ページ遷移後の会話復元 ← 実装済み（T11）、統合テスト待ち
- [x] AC-4 管理者による任意コンテキストON/OFF（settings.php + context_builder）
- [x] AC-5 必須項目OFF不可（context_builder で固定付与）
- [x] AC-6 セッション終了で本文削除（session_service::close_session）
- [x] AC-7 24時間で本文自動削除（cleanup_expired_sessions タスク）
- [x] AC-8 メタデータ管理画面で参照可能

---

## 5. 推奨チケット分割（初回作成）

### Epic 1: AI placement基盤
- [x] T1: placementプラグイン骨格
- [x] T2: provider接続アダプタ
- [x] T3: コンテキスト組み立てエンジン
- [x] T4: セッション永続化
- [x] T5: メッセージ送受信API
- [x] T6: 本文削除・24hタスク
- [x] T7: placement単体テスト

### Epic 2: local UI/管理
- [x] T8: localプラグイン骨格 + capability
- [x] T9: 表示制御 + アイコン配置
- [x] T10: チャットUI実装
- [x] T11: ページ遷移跨ぎ復元
- [x] T12: コンテキスト設定画面
- [x] T13: メタデータ管理画面

### Epic 3: 統合・運用
- [ ] T14: 統合テスト
- [ ] T15: セキュリティ/性能チューニング
- [ ] T16: リリースドキュメント整備

---

## 6. 現在の実装フェーズ（2026-04-18）

- **完了**: Epic 1（T1〜T7）、Epic 2（T8〜T13）
- **進行中**: Epic 3（T14 統合テスト）
- **次着手**: T15（セキュリティ/性能チューニング）→ T16（リリースドキュメント整備）

## 7. Sprint 4（T14）実施順

- [ ] S4-1: 受け入れ確認チェック（A/B/C/D）6項目の実行手順を固定化
- [ ] S4-2: AC-1〜AC-8 の手動統合テストを実施（環境: Moodle 5.1）
- [ ] S4-3: 不具合の再現条件・暫定回避策・恒久対応案を記録
- [ ] S4-4: T14 完了判定（失敗項目なし、または既知課題として合意済み）

## 8. T14 統合テスト観点表

### 8-1. 事前条件

- Moodle 5.1 の検証環境で `ai_placement_helpassistant` と `local_helpassistant` が有効化済み
- AI provider の切替が可能で、未設定状態も再現できる
- 教師権限ユーザー、権限なしユーザー、管理者ユーザーを準備済み
- `local_helpassistant/debugmode` の ON/OFF を切り替え可能
- AI policy 同意前/同意後の両状態を再現できる

### 8-2. A/B/C/D 先行チェック

- [ ] T14-A1: 権限なしユーザーで `aiplacement_helpassistant_*` API 呼び出しが拒否される
- [ ] T14-A2: provider 未設定時に `provider_not_configured` を返し、管理者 + debugmode で診断情報が見える
- [ ] T14-B1: 一般ユーザーには `debug_diagnostics` が返らない
- [ ] T14-B2: AI policy 未同意時に `policy_required` が返る
- [ ] T14-B3: policy 同意後は同一操作が成功する
- [ ] T14-B4: `session_id/reply/success/error_type/error_message` のレスポンス互換が維持される

### 8-3. AC-1〜AC-8 統合確認

- [ ] T14-AC1: course/module 画面かつ教師相当ユーザーにのみ起動 UI が表示される
- [ ] T14-AC2: UI から送信した質問が API を通じて回答表示まで完了する
- [ ] T14-AC3: ページ遷移後に既存 `session_id` で履歴が復元される
- [ ] T14-AC4: 管理設定変更が送信コンテキストへ反映される
- [ ] T14-AC5: 必須項目が UI 上も実データ上も無効化できない
- [ ] T14-AC6: セッション終了時に本文が削除され、再取得できない
- [ ] T14-AC7: 24時間経過セッションで本文のみ自動削除される
- [ ] T14-AC8: 本文削除後も管理画面でメタデータが参照できる

### 8-4. 記録ルール

- NG は「再現手順」「期待結果」「実結果」「暫定回避策」「恒久対応案」を 1 セットで記録する
- UI 問題と API 問題は分離して記録し、再現ページ URL を残す
- T14 は先行チェック 6 項目と AC-1〜AC-8 が完了した時点で完了判定する

## 9. Epic 3 実行計画

### 9-1. Sprint 4: T14 統合テスト

- 目的: 実装済み機能の結合点を確認し、リリース阻害要因を洗い出す
- 完了条件: T14-A1〜B4 と T14-AC1〜AC8 が全件実施済み
- 成果物: テスト結果表、既知課題一覧、修正要否の判定

### 9-2. Sprint 5: T15 セキュリティ/性能チューニング

- 重点1: 送信データ最小化とマスキングの再点検
- 重点2: capability・context・token のサーバ側最終防衛の確認
- 重点3: 失敗時再試行方針、管理者向け障害ヒント、ユーザー/コース単位レート制限の方針確定
- 重点4: 大きめコンテキスト時の性能確認（A-7-4）を Moodle 環境で実施
- 完了条件: C-1/C-2 と A-7-4 の未完了項目に方針だけでなく検証結果が付く

### 9-3. Sprint 6: T16 リリース準備

- README と管理者向け導入手順を現実の設定画面・運用フローに合わせて更新
- 受け入れ結果を反映して既知課題・制約・運用注意点を整理
- リリース判定に必要な最終チェックリストを作成

### 9-4. 次アクション

- [ ] N1: `DEVELOPMENT_TICKETS.md` に T14 実施結果記録欄を追加
- [ ] N2: Moodle 5.1 検証環境で T14-A1 から順に実施
- [ ] N3: T14 の結果を踏まえて T15 の修正対象を確定

