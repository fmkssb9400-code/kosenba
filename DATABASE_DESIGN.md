# こせんばデータベース設計書

## ER図概要

```
[categories] 1----N [coins] N----N [buyers] (coin_buyer_strengths)
    |                |                  |
    |                |                  1
    |                1                  |
    |                |                  N
    |                N            [buyer_contacts]
    |           [coin_metals] 
    |                |
    |                1
    |                |
    |                N
    |          [metal_rates]
    |                |
    |                1
    |                |
    |                N
    |          [melt_values]
    |                
    N                
[articles]     [conditions] 1----N [market_price_records]
                    |                       |
                    N                       1
                    |                       |
                    1                       N
              [coin_conditions]      [coins]
```

## テーブル設計詳細

### 1. categories（カテゴリマスタ）
古銭の大分類を管理
```sql
CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT 'カテゴリ名',
    slug VARCHAR(100) NOT NULL UNIQUE COMMENT 'URL用スラッグ',
    description TEXT COMMENT 'カテゴリ説明',
    sort_order INT DEFAULT 0 COMMENT '表示順',
    is_active BOOLEAN DEFAULT TRUE COMMENT '有効フラグ',
    seo_title VARCHAR(200) COMMENT 'SEOタイトル',
    seo_description VARCHAR(300) COMMENT 'SEO説明文',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_slug (slug),
    INDEX idx_sort_order (sort_order),
    INDEX idx_is_active (is_active)
) COMMENT='古銭カテゴリマスタ';
```

### 2. coins（古銭マスタ）
古銭の基本情報を管理
```sql
CREATE TABLE coins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL COMMENT 'カテゴリID',
    name VARCHAR(200) NOT NULL COMMENT '古銭名',
    slug VARCHAR(200) NOT NULL UNIQUE COMMENT 'URL用スラッグ',
    year_start INT COMMENT '発行開始年',
    year_end INT COMMENT '発行終了年',
    denomination VARCHAR(50) COMMENT '額面',
    era VARCHAR(50) COMMENT '時代（明治、大正、昭和等）',
    material VARCHAR(100) COMMENT '材質',
    weight_grams DECIMAL(8,3) COMMENT '重量（グラム）',
    diameter_mm DECIMAL(6,2) COMMENT '直径（mm）',
    thickness_mm DECIMAL(5,2) COMMENT '厚さ（mm）',
    mintage BIGINT COMMENT '発行枚数',
    rarity_score INT DEFAULT 1 COMMENT '希少度スコア（1-10）',
    description TEXT COMMENT '詳細説明',
    historical_note TEXT COMMENT '歴史的背景',
    identification_tips TEXT COMMENT '識別ポイント',
    main_image_url VARCHAR(500) COMMENT 'メイン画像URL',
    is_active BOOLEAN DEFAULT TRUE COMMENT '有効フラグ',
    seo_title VARCHAR(200) COMMENT 'SEOタイトル',
    seo_description VARCHAR(300) COMMENT 'SEO説明文',
    seo_keywords VARCHAR(500) COMMENT 'SEOキーワード',
    view_count BIGINT DEFAULT 0 COMMENT '閲覧数',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (category_id) REFERENCES categories(id),
    INDEX idx_category_id (category_id),
    INDEX idx_slug (slug),
    INDEX idx_year_start (year_start),
    INDEX idx_year_end (year_end),
    INDEX idx_rarity_score (rarity_score),
    INDEX idx_is_active (is_active),
    INDEX idx_view_count (view_count),
    FULLTEXT idx_search (name, description)
) COMMENT='古銭マスタ';
```

### 3. conditions（保存状態マスタ）
古銭の保存状態を定義
```sql
CREATE TABLE conditions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL COMMENT '状態名',
    code VARCHAR(20) NOT NULL UNIQUE COMMENT '状態コード',
    description TEXT COMMENT '状態説明',
    grade_numeric INT COMMENT '数値グレード（高いほど良い）',
    sort_order INT DEFAULT 0 COMMENT '表示順',
    is_active BOOLEAN DEFAULT TRUE COMMENT '有効フラグ',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_code (code),
    INDEX idx_grade_numeric (grade_numeric),
    INDEX idx_sort_order (sort_order)
) COMMENT='保存状態マスタ';
```

### 4. coin_metals（古銭地金情報）
古銭の金銀含有量情報
```sql
CREATE TABLE coin_metals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coin_id BIGINT UNSIGNED NOT NULL COMMENT '古銭ID',
    metal_type ENUM('gold', 'silver', 'platinum', 'copper') NOT NULL COMMENT '金属種別',
    purity DECIMAL(5,3) NOT NULL COMMENT '品位（0.999等）',
    weight_grams DECIMAL(8,3) NOT NULL COMMENT '該当金属重量（グラム）',
    is_active BOOLEAN DEFAULT TRUE COMMENT '有効フラグ',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE,
    UNIQUE KEY unique_coin_metal (coin_id, metal_type),
    INDEX idx_coin_id (coin_id),
    INDEX idx_metal_type (metal_type)
) COMMENT='古銭地金情報';
```

### 5. metal_rates（金銀相場）
日次の金銀相場を保存
```sql
CREATE TABLE metal_rates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    metal_type ENUM('gold', 'silver', 'platinum', 'copper') NOT NULL COMMENT '金属種別',
    rate_date DATE NOT NULL COMMENT '相場日付',
    rate_per_gram DECIMAL(10,2) NOT NULL COMMENT '1グラム単価（円）',
    source VARCHAR(100) COMMENT 'データソース',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    UNIQUE KEY unique_metal_date (metal_type, rate_date),
    INDEX idx_metal_type (metal_type),
    INDEX idx_rate_date (rate_date)
) COMMENT='金銀相場';
```

### 6. melt_values（地金換算値）
古銭の地金換算価格を保存（キャッシュ用）
```sql
CREATE TABLE melt_values (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coin_id BIGINT UNSIGNED NOT NULL COMMENT '古銭ID',
    calculation_date DATE NOT NULL COMMENT '計算日',
    total_value_yen DECIMAL(10,2) NOT NULL COMMENT '地金換算総額（円）',
    gold_value_yen DECIMAL(10,2) DEFAULT 0 COMMENT '金価値（円）',
    silver_value_yen DECIMAL(10,2) DEFAULT 0 COMMENT '銀価値（円）',
    platinum_value_yen DECIMAL(10,2) DEFAULT 0 COMMENT 'プラチナ価値（円）',
    copper_value_yen DECIMAL(10,2) DEFAULT 0 COMMENT '銅価値（円）',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE,
    UNIQUE KEY unique_coin_date (coin_id, calculation_date),
    INDEX idx_coin_id (coin_id),
    INDEX idx_calculation_date (calculation_date),
    INDEX idx_total_value (total_value_yen)
) COMMENT='地金換算値';
```

### 7. market_price_records（市場価格記録）
古銭の市場価格を記録
```sql
CREATE TABLE market_price_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coin_id BIGINT UNSIGNED NOT NULL COMMENT '古銭ID',
    condition_id BIGINT UNSIGNED NOT NULL COMMENT '保存状態ID',
    record_date DATE NOT NULL COMMENT '記録日',
    price_min DECIMAL(12,2) COMMENT '最低価格（円）',
    price_max DECIMAL(12,2) COMMENT '最高価格（円）',
    price_average DECIMAL(12,2) COMMENT '平均価格（円）',
    sample_count INT DEFAULT 1 COMMENT 'サンプル数',
    data_source VARCHAR(200) COMMENT 'データソース',
    note TEXT COMMENT '備考',
    is_verified BOOLEAN DEFAULT FALSE COMMENT '検証済みフラグ',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE,
    FOREIGN KEY (condition_id) REFERENCES conditions(id),
    INDEX idx_coin_condition (coin_id, condition_id),
    INDEX idx_record_date (record_date),
    INDEX idx_price_average (price_average)
) COMMENT='市場価格記録';
```

### 8. buyers（買取業者）
買取業者情報を管理
```sql
CREATE TABLE buyers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL COMMENT '業者名',
    slug VARCHAR(200) NOT NULL UNIQUE COMMENT 'URL用スラッグ',
    company_type ENUM('individual', 'company', 'chain') NOT NULL COMMENT '業者種別',
    description TEXT COMMENT '業者説明',
    strengths TEXT COMMENT '強み・特徴',
    website_url VARCHAR(500) COMMENT '公式サイトURL',
    business_hours VARCHAR(200) COMMENT '営業時間',
    established_year INT COMMENT '設立年',
    license_number VARCHAR(100) COMMENT '許可番号',
    rating_score DECIMAL(3,2) DEFAULT 0 COMMENT '評価スコア（5点満点）',
    review_count INT DEFAULT 0 COMMENT 'レビュー数',
    is_featured BOOLEAN DEFAULT FALSE COMMENT '注目業者フラグ',
    is_active BOOLEAN DEFAULT TRUE COMMENT '有効フラグ',
    seo_title VARCHAR(200) COMMENT 'SEOタイトル',
    seo_description VARCHAR(300) COMMENT 'SEO説明文',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_slug (slug),
    INDEX idx_company_type (company_type),
    INDEX idx_rating_score (rating_score),
    INDEX idx_is_featured (is_featured),
    INDEX idx_is_active (is_active),
    FULLTEXT idx_search (name, description)
) COMMENT='買取業者';
```

### 9. buyer_contacts（買取業者連絡先）
買取業者の連絡先情報
```sql
CREATE TABLE buyer_contacts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id BIGINT UNSIGNED NOT NULL COMMENT '買取業者ID',
    contact_type ENUM('phone', 'email', 'address', 'fax') NOT NULL COMMENT '連絡先種別',
    value VARCHAR(300) NOT NULL COMMENT '連絡先値',
    label VARCHAR(100) COMMENT 'ラベル',
    is_primary BOOLEAN DEFAULT FALSE COMMENT 'メイン連絡先フラグ',
    is_public BOOLEAN DEFAULT TRUE COMMENT '公開フラグ',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (buyer_id) REFERENCES buyers(id) ON DELETE CASCADE,
    INDEX idx_buyer_id (buyer_id),
    INDEX idx_contact_type (contact_type),
    INDEX idx_is_primary (is_primary)
) COMMENT='買取業者連絡先';
```

### 10. coin_buyer_strengths（古銭×買取業者関連度）
古銭ジャンルと買取業者の得意度を管理
```sql
CREATE TABLE coin_buyer_strengths (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coin_id BIGINT UNSIGNED NOT NULL COMMENT '古銭ID',
    buyer_id BIGINT UNSIGNED NOT NULL COMMENT '買取業者ID',
    strength_level ENUM('low', 'medium', 'high', 'expert') NOT NULL COMMENT '得意度レベル',
    specialization_note VARCHAR(500) COMMENT '専門性メモ',
    last_updated DATE COMMENT '最終更新日',
    is_active BOOLEAN DEFAULT TRUE COMMENT '有効フラグ',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (coin_id) REFERENCES coins(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES buyers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_coin_buyer (coin_id, buyer_id),
    INDEX idx_coin_id (coin_id),
    INDEX idx_buyer_id (buyer_id),
    INDEX idx_strength_level (strength_level)
) COMMENT='古銭×買取業者関連度';
```

### 11. articles（SEO記事）
SEO記事を管理
```sql
CREATE TABLE articles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(300) NOT NULL COMMENT '記事タイトル',
    slug VARCHAR(300) NOT NULL UNIQUE COMMENT 'URL用スラッグ',
    category VARCHAR(100) NOT NULL COMMENT '記事カテゴリ',
    excerpt TEXT COMMENT '記事要約',
    content LONGTEXT NOT NULL COMMENT '記事本文',
    featured_image_url VARCHAR(500) COMMENT 'アイキャッチ画像URL',
    author VARCHAR(100) COMMENT '著者名',
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft' COMMENT 'ステータス',
    published_at TIMESTAMP NULL COMMENT '公開日時',
    view_count BIGINT DEFAULT 0 COMMENT '閲覧数',
    seo_title VARCHAR(200) COMMENT 'SEOタイトル',
    seo_description VARCHAR(300) COMMENT 'SEO説明文',
    seo_keywords VARCHAR(500) COMMENT 'SEOキーワード',
    is_featured BOOLEAN DEFAULT FALSE COMMENT '注目記事フラグ',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_slug (slug),
    INDEX idx_category (category),
    INDEX idx_status (status),
    INDEX idx_published_at (published_at),
    INDEX idx_view_count (view_count),
    INDEX idx_is_featured (is_featured),
    FULLTEXT idx_search (title, excerpt, content)
) COMMENT='SEO記事';
```

### 12. users（管理者ユーザー）
管理者認証用
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL COMMENT '管理者名',
    email VARCHAR(255) NOT NULL UNIQUE COMMENT 'メールアドレス',
    email_verified_at TIMESTAMP NULL COMMENT 'メール認証日時',
    password VARCHAR(255) NOT NULL COMMENT 'パスワード',
    role ENUM('admin', 'editor', 'viewer') DEFAULT 'editor' COMMENT '権限',
    is_active BOOLEAN DEFAULT TRUE COMMENT '有効フラグ',
    last_login_at TIMESTAMP NULL COMMENT '最終ログイン',
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_is_active (is_active)
) COMMENT='管理者ユーザー';
```

## インデックス最適化戦略

### 複合インデックス
```sql
-- 古銭検索用
ALTER TABLE coins ADD INDEX idx_category_active_rarity (category_id, is_active, rarity_score);

-- 価格記録検索用  
ALTER TABLE market_price_records ADD INDEX idx_coin_date_condition (coin_id, record_date, condition_id);

-- 地金換算検索用
ALTER TABLE melt_values ADD INDEX idx_date_value (calculation_date, total_value_yen);

-- 買取業者検索用
ALTER TABLE buyers ADD INDEX idx_active_featured_rating (is_active, is_featured, rating_score);
```

### パーティショニング戦略（将来）
```sql
-- 価格記録テーブルの月次分割
ALTER TABLE market_price_records 
PARTITION BY RANGE (YEAR(record_date) * 100 + MONTH(record_date)) (
    PARTITION p202401 VALUES LESS THAN (202402),
    PARTITION p202402 VALUES LESS THAN (202403),
    -- ... 月次で継続
);
```

## データ保守戦略

### 定期バッチ処理
1. **金銀相場更新**: 毎日朝夕2回
2. **地金換算値更新**: 相場更新後に実行
3. **価格推移集計**: 週次で集計テーブル更新
4. **SEOスコア更新**: 月次で検索順位等を反映

### データアーカイブ
- 2年以上古い価格記録は月次サマリに集約
- ログテーブルは四半期ごとにアーカイブ