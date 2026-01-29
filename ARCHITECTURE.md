# 古銭データベース型Webサービス「こせんば」アーキテクチャ設計書

## 1. サービス概要

### 目的
古銭・旧紙幣・記念硬貨の価値を、地金相場・市場取引データ・保存状態をもとに構造化し、価格傾向の可視化と最適な売却先選定を支援する古銭価値データベースプラットフォーム。

### ビジョン
- 古銭の価値情報を「資産化」
- SEOとデータ蓄積による参入障壁構築
- 買取会社比較による収益化
- 将来的なM&A前提の設計

## 2. システムアーキテクチャ

### 技術スタック
```
Frontend: Blade Templates + Tailwind CSS（SEO特化）
Backend: Laravel 10.x (LTS)
Database: MySQL 8.0
Admin: Filament 3.x
Authentication: Laravel Sanctum（管理者のみ）
Caching: Redis
Web Server: Nginx
Environment: Docker（開発/本番共通）
```

### レイヤー構成
```
┌─────────────────────────┐
│    Presentation Layer   │  Blade Views / API Routes
├─────────────────────────┤
│     Controller Layer    │  HTTP Controllers / Form Requests
├─────────────────────────┤
│      Service Layer      │  Business Logic Services
├─────────────────────────┤
│     Repository Layer    │  Data Access Objects
├─────────────────────────┤
│      Model Layer        │  Eloquent Models / Relations
├─────────────────────────┤
│     Database Layer      │  MySQL / Redis
└─────────────────────────┘
```

## 3. コアモジュール設計

### 3.1 古銭データベースモジュール
- **責務**: 古銭情報の管理、分類、検索
- **主要クラス**: 
  - `Coin` (Model)
  - `CoinService` (Service)
  - `CoinRepository` (Repository)
  - `CoinController` (Controller)

### 3.2 価格管理モジュール
- **責務**: 地金換算、市場価格、価格推移の管理
- **主要クラス**:
  - `MetalRate` (Model) - 金銀相場
  - `MeltValue` (Model) - 地金換算
  - `MarketPriceRecord` (Model) - 市場価格記録
  - `PriceCalculationService` (Service)

### 3.3 買取業者モジュール
- **責務**: 買取業者情報、古銭との関連度管理
- **主要クラス**:
  - `Buyer` (Model)
  - `CoinBuyerStrength` (Model)
  - `BuyerService` (Service)

### 3.4 SEOコンテンツモジュール
- **責務**: 記事管理、SEO最適化
- **主要クラス**:
  - `Article` (Model)
  - `ArticleService` (Service)
  - `SeoOptimizationService` (Service)

## 4. セキュリティ設計

### 認証・認可
- **一般ユーザー**: 認証不要（読み取り専用）
- **管理者**: Laravel Sanctum + Filament認証
- **API**: Rate Limiting適用

### データ保護
- **個人情報**: 一般ユーザーから収集しない
- **管理データ**: 暗号化保存
- **バックアップ**: 日次自動バックアップ

## 5. パフォーマンス設計

### キャッシュ戦略
- **ページキャッシュ**: 古銭詳細ページ（1時間）
- **データキャッシュ**: 金銀相場（30分）
- **検索結果**: Redis（15分）

### DB最適化
- **インデックス**: 検索項目に適切なインデックス
- **分割**: 価格履歴テーブルの月次分割
- **クエリ最適化**: N+1問題の回避

## 6. SEO設計

### URL構造
```
/ - トップページ
/coins - 古銭一覧
/coins/{category} - カテゴリ別一覧
/coins/{category}/{slug} - 古銭詳細
/coins/{category}/{slug}/prices - 価格推移
/buyers - 買取業者一覧  
/buyers/{slug} - 買取業者詳細
/magazine - 記事一覧
/magazine/{category} - 記事カテゴリ
/magazine/{category}/{slug} - 記事詳細
```

### メタデータ戦略
- **タイトル**: 商品名 + 価値情報 + ブランド名
- **ディスクリプション**: 価格レンジ + 特徴 + 価値情報
- **構造化データ**: Product Schema / Article Schema

## 7. 外部連携設計

### 金銀相場API
- **データソース**: 公開相場情報API
- **更新頻度**: 1日2回（朝・夕）
- **エラー処理**: 前回値保持＋アラート

### 画像管理
- **ストレージ**: AWS S3 / CloudFront
- **最適化**: 自動リサイズ・WebP変換
- **CDN**: 画像配信高速化

## 8. 監視・運用設計

### ログ管理
- **アプリケーション**: Laravel Log
- **アクセス**: Nginx Access Log
- **エラー**: Sentry連携

### 監視項目
- **レスポンス時間**: <200ms目標
- **可用性**: 99.9%目標
- **データベース**: コネクション数、クエリ実行時間
- **相場更新**: 取得成功率

## 9. スケーラビリティ設計

### 段階的拡張計画
1. **Phase 1**: 古銭特化（MVP）
2. **Phase 2**: 切手・骨董品拡張
3. **Phase 3**: API提供・B2B展開
4. **Phase 4**: AI価格予測機能

### 技術的拡張ポイント
- **DB分離**: 読み書き分離対応
- **マイクロサービス**: モジュール別分離可能
- **キューイング**: 重い処理の非同期化
- **CDN**: 静的ファイル配信最適化