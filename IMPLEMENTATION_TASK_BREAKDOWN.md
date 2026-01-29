# こせんば 実装タスク分解（開発順）

## 全体開発フェーズ

### Phase 1: 基盤構築（期間: 2週間）
- Laravel プロジェクト初期設定
- データベース設計・マイグレーション
- 基本認証システム
- 管理画面基盤

### Phase 2: コア機能開発（期間: 3週間）
- 古銭データベース機能
- 価格管理システム
- 基本的なフロントエンド

### Phase 3: 拡張機能開発（期間: 2週間）
- 買取業者管理
- 記事・コンテンツ管理
- 検索・フィルタリング機能

### Phase 4: 統合・最適化（期間: 1週間）
- SEO最適化
- パフォーマンス調整
- テスト・バグ修正

---

## Phase 1: 基盤構築（詳細タスク）

### 1.1 Laravel プロジェクト初期設定（1日目）

```bash
# 環境構築タスク
□ Laravel 10.x プロジェクト作成
□ 必要パッケージのインストール
□ 環境設定ファイル（.env）設定
□ データベース接続設定
□ Vite設定（Tailwind CSS）
□ Git リポジトリ初期化
```

**具体的な作業内容:**
```bash
# プロジェクト作成
composer create-project laravel/laravel kosenba
cd kosenba

# 必要パッケージインストール
composer require filament/filament
composer require spatie/laravel-sluggable
composer require intervention/image
composer require barryvdh/laravel-dompdf
composer require spatie/laravel-sitemap

# フロントエンド設定
npm install
npm install -D tailwindcss @tailwindcss/forms @tailwindcss/typography
npm install alpinejs
npm install chart.js

# Filament インストール
php artisan filament:install --panels
```

### 1.2 データベース設計・マイグレーション作成（2日目）

```bash
# データベースタスク
□ マイグレーションファイル作成（全12テーブル）
□ シーダーファイル作成
□ 初期データ投入用CSVファイル準備
□ データベース実行・確認
```

**マイグレーション作成順序:**
1. users（ユーザー認証用）
2. categories（カテゴリマスタ）
3. conditions（保存状態マスタ）
4. coins（古銭マスタ）
5. metal_rates（金銀相場）
6. coin_metals（古銭地金情報）
7. melt_values（地金換算値）
8. market_price_records（市場価格記録）
9. buyers（買取業者）
10. buyer_contacts（買取業者連絡先）
11. coin_buyer_strengths（古銭×買取業者関連度）
12. articles（SEO記事）

### 1.3 Eloquentモデル作成（3日目）

```bash
# モデル作成タスク
□ 全モデルファイル作成（12個）
□ リレーション定義
□ アクセサ・ミューテータ実装
□ スコープ定義
□ バリデーションルール定義
```

**モデル作成順序:**
1. User, Category, Condition（基本モデル）
2. Coin（中核モデル）
3. MetalRate, CoinMetal, MeltValue（価格関連）
4. MarketPriceRecord（市場価格）
5. Buyer, BuyerContact, CoinBuyerStrength（買取業者）
6. Article（記事）

### 1.4 管理画面基盤構築（4-5日目）

```bash
# Filament設定タスク
□ Filament管理画面設定
□ 認証システム設定
□ ダッシュボード作成
□ 基本ナビゲーション設定
□ ユーザー管理機能
```

**具体的な実装:**
```bash
# Filament設定
php artisan make:filament-user
php artisan filament:install --panels

# カスタムページ作成
php artisan make:filament-page Dashboard

# ウィジェット作成
php artisan make:filament-widget StatsOverview
php artisan make:filament-widget CoinActivityChart
php artisan make:filament-widget RecentActivityWidget
```

### 1.5 基本認証・権限管理（6-7日目）

```bash
# 認証・権限タスク
□ ユーザー認証機能実装
□ 権限システム設計（admin/editor/viewer）
□ ミドルウェア設定
□ 認証ガード設定
□ パスワードリセット機能
```

---

## Phase 2: コア機能開発（詳細タスク）

### 2.1 古銭管理システム（1-3日目）

```bash
# 古銭管理タスク
□ CoinResource作成・設定
□ CategoryResource作成・設定
□ ConditionResource作成・設定
□ 画像アップロード機能
□ バリデーション実装
□ 一括操作機能
```

**具体的な実装:**
```bash
# Resource作成
php artisan make:filament-resource Coin --generate
php artisan make:filament-resource Category --generate
php artisan make:filament-resource Condition --generate

# RelationManager作成
php artisan make:filament-relation-manager CoinResource coinMetals
php artisan make:filament-relation-manager CoinResource marketPriceRecords
```

### 2.2 価格管理システム（4-6日目）

```bash
# 価格管理タスク
□ MetalRateResource作成
□ MarketPriceRecordResource作成
□ MeltValueResource作成
□ 価格計算ロジック実装
□ 相場更新バッチ処理
□ 価格履歴管理機能
```

**価格計算ロジック実装:**
- 地金換算価格の自動計算
- 市場価格の集計・平均化
- 価格推移グラフデータ生成
- 相場API連携（将来拡張）

### 2.3 Repository・Service層実装（7-9日目）

```bash
# ビジネスロジック層タスク
□ CoinRepository作成
□ PriceRepository作成
□ BuyerRepository作成
□ ArticleRepository作成
□ CoinService作成
□ PriceService作成
□ BuyerRecommendationService作成
□ ArticleService作成
```

### 2.4 フロントエンド基盤（10-12日目）

```bash
# フロントエンドタスク
□ ベースレイアウト作成
□ ヘッダー・フッター実装
□ パンくずナビゲーション
□ レスポンシブ対応
□ 基本CSS/JSコンポーネント
```

### 2.5 古銭詳細ページ実装（13-15日目）

```bash
# 古銭詳細ページタスク
□ CoinController実装
□ 古銭詳細Bladeテンプレート作成
□ 価格表示機能
□ 地金換算表示
□ 関連古銭表示
□ SEO最適化
□ 構造化データ実装
```

---

## Phase 3: 拡張機能開発（詳細タスク）

### 3.1 買取業者管理システム（1-3日目）

```bash
# 買取業者管理タスク
□ BuyerResource作成・設定
□ BuyerContactResource作成
□ CoinBuyerStrengthResource作成
□ 買取業者詳細ページ実装
□ 推奨ロジック実装
```

### 3.2 記事・コンテンツ管理（4-6日目）

```bash
# 記事管理タスク
□ ArticleResource作成・設定
□ Markdown エディタ設定
□ 記事一覧・詳細ページ実装
□ カテゴリ別表示機能
□ 関連記事機能
□ RSS フィード生成
```

### 3.3 検索・フィルタリング機能（7-9日目）

```bash
# 検索機能タスク
□ 全文検索実装
□ フィルタリング機能
□ 検索サジェスト機能（Ajax）
□ 古銭一覧ページ完成
□ 買取業者一覧ページ完成
□ ソート機能
```

### 3.4 API実装（10-11日目）

```bash
# API機能タスク
□ 価格情報API
□ 検索サジェストAPI
□ 閲覧数カウントAPI
□ 金銀相場API
□ レート制限設定
```

### 3.5 追加ページ実装（12-14日目）

```bash
# その他ページタスク
□ トップページ実装
□ カテゴリ一覧ページ
□ 価格推移ページ
□ 買取業者比較ページ
□ サイトマップ実装
□ お問い合わせページ
```

---

## Phase 4: 統合・最適化（詳細タスク）

### 4.1 SEO最適化（1-2日目）

```bash
# SEO最適化タスク
□ メタタグ最適化
□ 構造化データ完成
□ XMLサイトマップ生成
□ robots.txt設定
□ パンくずナビ最適化
□ 内部リンク構造最適化
```

### 4.2 パフォーマンス最適化（3-4日目）

```bash
# パフォーマンス最適化タスク
□ データベースクエリ最適化
□ Eager Loading設定
□ キャッシュ機能実装
□ 画像最適化・CDN設定
□ CSS/JS最小化
□ ページ読み込み速度改善
```

### 4.3 テスト・品質保証（5-6日目）

```bash
# テスト・QAタスク
□ 単体テスト作成
□ 機能テスト作成
□ ブラウザテスト実行
□ レスポンシブデザイン確認
□ SEOチェック
□ アクセシビリティ確認
```

### 4.4 本番環境準備（7日目）

```bash
# デプロイ準備タスク
□ 本番環境設定
□ データベース本番投入
□ SSL証明書設定
□ ドメイン設定
□ バックアップ体制構築
□ モニタリング設定
```

---

## 開発環境・ツール設定

### 必要な開発環境
```bash
# 基本環境
- PHP 8.1以上
- Composer 2.x
- Node.js 18.x以上
- MySQL 8.0 または PostgreSQL 14.x
- Redis（キャッシュ用）

# 開発ツール
- VS Code / PHPStorm
- Git
- Docker（推奨）
- Laravel Debugbar
- Laravel Telescope（開発時）
```

### パッケージ依存関係
```json
{
  "require": {
    "laravel/framework": "^10.0",
    "filament/filament": "^3.0",
    "spatie/laravel-sluggable": "^3.5",
    "intervention/image": "^2.7",
    "barryvdh/laravel-dompdf": "^2.0",
    "spatie/laravel-sitemap": "^7.0"
  },
  "require-dev": {
    "laravel/telescope": "^4.0",
    "barryvdh/laravel-debugbar": "^3.8",
    "pestphp/pest": "^2.0"
  }
}
```

---

## マイルストーン・チェックポイント

### マイルストーン1: 基盤完成（1週間後）
- [ ] データベース設計完了
- [ ] 管理画面でデータCRUD可能
- [ ] 基本認証動作確認

### マイルストーン2: コア機能完成（3週間後）
- [ ] 古銭詳細ページ表示
- [ ] 価格計算機能動作
- [ ] 管理画面でデータ管理可能

### マイルストーン3: 機能完成（5週間後）
- [ ] 全ページ実装完了
- [ ] 検索・フィルタ機能動作
- [ ] SEO基本対応完了

### マイルストーン4: 本番リリース（6週間後）
- [ ] 全機能テスト完了
- [ ] パフォーマンス最適化完了
- [ ] 本番環境デプロイ完了

---

## 開発時の注意点

### データ設計
- 将来の拡張性を考慮したテーブル設計
- 適切なインデックス設定
- データ整合性の保証

### セキュリティ
- 入力値の適切なバリデーション
- XSS/CSRF対策
- SQLインジェクション対策
- ファイルアップロード制限

### パフォーマンス
- N+1問題の回避
- 適切なキャッシュ戦略
- データベースクエリ最適化
- 画像最適化

### SEO
- セマンティックHTML構造
- 適切なメタデータ
- 構造化データ実装
- サイトマップ生成

---

## リスク・課題管理

### 技術リスク
1. **データ量増加によるパフォーマンス低下**
   - 対策: 適切なインデックス設計、キャッシュ機能
   - 想定時期: 古銭データ1万件以上

2. **外部API（金銀相場）の停止**
   - 対策: 複数データソース確保、手動更新機能
   - 想定時期: 本番運用開始後

3. **画像ストレージ容量**
   - 対策: CDN利用、画像最適化
   - 想定時期: 古銭画像1万枚以上

### スケジュールリスク
1. **複雑なUI実装による遅延**
   - 対策: MVP重視、段階的改善
   - バッファ: 各フェーズに2-3日

2. **データ投入作業の想定以上の時間**
   - 対策: 半自動化ツール作成
   - バッファ: 1週間

### 品質リスク
1. **SEO効果の不確実性**
   - 対策: 基本的なSEO対策を確実に実装
   - 検証: Google Search Console導入

2. **ユーザビリティの問題**
   - 対策: 段階的なユーザーテスト
   - 改善: 継続的なUI/UX改善

この実装タスク分解により、6週間での着実な開発進行が可能になります。各フェーズでの成果物を明確にし、リスクを事前に把握することで、品質の高いサービスを構築できます。