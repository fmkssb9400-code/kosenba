# こせんば ルーティング設計書

## 1. URL設計方針

### SEO最適化のURL構造
- 階層的でわかりやすいURL構造
- 日本語は含まず、英数字とハイフンのみ使用
- RESTfulな設計を基本とし、リソースベースのURL
- 検索エンジンにフレンドリーな構造

### パフォーマンス考慮
- できるだけ少ないパラメータで情報を特定
- キャッシュしやすいURL構造
- CDNでのキャッシュを考慮した静的リソースパス

## 2. ルーティング一覧

### 2.1 フロントエンド（パブリック）ルート

```php
// routes/web.php

// ========== トップページ ==========
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [SearchController::class, 'index'])->name('search');

// ========== 古銭関連 ==========
// 古銭一覧・カテゴリ一覧
Route::get('/coins', [CoinController::class, 'index'])->name('coins.index');
Route::get('/coins/categories', [CategoryController::class, 'index'])->name('categories.index');

// カテゴリ別古銭一覧
Route::get('/coins/category/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');

// 古銭詳細
Route::get('/coins/{coin:slug}', [CoinController::class, 'show'])->name('coins.show');

// 価格推移ページ
Route::get('/coins/{coin:slug}/prices', [CoinController::class, 'prices'])->name('coins.prices');

// 地金換算ページ
Route::get('/coins/{coin:slug}/melt-value', [CoinController::class, 'meltValue'])->name('coins.melt-value');

// ========== 買取業者関連 ==========
// 買取業者一覧
Route::get('/buyers', [BuyerController::class, 'index'])->name('buyers.index');

// 買取業者詳細
Route::get('/buyers/{buyer:slug}', [BuyerController::class, 'show'])->name('buyers.show');

// 古銭別おすすめ買取業者
Route::get('/coins/{coin:slug}/buyers', [CoinController::class, 'buyers'])->name('coins.buyers');

// ========== 記事・コンテンツ関連 ==========
// 記事一覧
Route::get('/magazine', [ArticleController::class, 'index'])->name('articles.index');

// カテゴリ別記事一覧
Route::get('/magazine/{category}', [ArticleController::class, 'category'])->name('articles.category');

// 記事詳細
Route::get('/magazine/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');

// ========== サービス情報 ==========
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/sitemap', [SitemapController::class, 'index'])->name('sitemap');

// ========== API（フロントエンド用AJAX） ==========
Route::prefix('api')->name('api.')->group(function () {
    // 検索サジェスト
    Route::get('/suggest/coins', [Api\SearchController::class, 'suggestCoins'])->name('suggest.coins');
    Route::get('/suggest/buyers', [Api\SearchController::class, 'suggestBuyers'])->name('suggest.buyers');
    
    // 価格情報API
    Route::get('/coins/{coin:slug}/latest-prices', [Api\CoinController::class, 'latestPrices'])->name('coins.latest-prices');
    Route::get('/coins/{coin:slug}/price-history', [Api\CoinController::class, 'priceHistory'])->name('coins.price-history');
    
    // 地金相場API
    Route::get('/metal-rates/latest', [Api\MetalRateController::class, 'latest'])->name('metal-rates.latest');
    Route::get('/metal-rates/history', [Api\MetalRateController::class, 'history'])->name('metal-rates.history');
    
    // 閲覧数更新
    Route::post('/coins/{coin:slug}/view', [Api\CoinController::class, 'incrementView'])->name('coins.view');
    Route::post('/articles/{article:slug}/view', [Api\ArticleController::class, 'incrementView'])->name('articles.view');
});
```

### 2.2 管理者用ルート（Filament）

```php
// config/filament.php で設定
'path' => 'admin',

// 管理画面のルート
// /admin/* - Filamentが自動生成
// /admin/login - ログイン画面
// /admin/dashboard - ダッシュボード
// /admin/coins - 古銭管理
// /admin/categories - カテゴリ管理
// /admin/buyers - 買取業者管理
// /admin/articles - 記事管理
// /admin/market-price-records - 価格記録管理
// /admin/metal-rates - 相場管理
// /admin/users - ユーザー管理
```

### 2.3 XMLサイトマップ用ルート

```php
// routes/web.php

// XMLサイトマップ
Route::get('/sitemap.xml', [SitemapController::class, 'xml'])->name('sitemap.xml');
Route::get('/sitemap-coins.xml', [SitemapController::class, 'coins'])->name('sitemap.coins');
Route::get('/sitemap-buyers.xml', [SitemapController::class, 'buyers'])->name('sitemap.buyers');
Route::get('/sitemap-articles.xml', [SitemapController::class, 'articles'])->name('sitemap.articles');

// RSSフィード
Route::get('/feed', [FeedController::class, 'articles'])->name('feed');
```

## 3. ルートパラメータ設計

### 3.1 スラッグベースルーティング

```php
// Model Binding設定（RouteServiceProvider）
Route::model('coin', \App\Models\Coin::class);
Route::model('category', \App\Models\Category::class);
Route::model('buyer', \App\Models\Buyer::class);
Route::model('article', \App\Models\Article::class);

// 自動スラッグ解決
Route::bind('coin', function ($value) {
    return \App\Models\Coin::where('slug', $value)
        ->where('is_active', true)
        ->firstOrFail();
});

Route::bind('category', function ($value) {
    return \App\Models\Category::where('slug', $value)
        ->where('is_active', true)
        ->firstOrFail();
});

Route::bind('buyer', function ($value) {
    return \App\Models\Buyer::where('slug', $value)
        ->where('is_active', true)
        ->firstOrFail();
});

Route::bind('article', function ($value) {
    return \App\Models\Article::where('slug', $value)
        ->where('status', 'published')
        ->where('published_at', '<=', now())
        ->firstOrFail();
});
```

### 3.2 バリデーション規則

```php
// URLパラメータのバリデーション
Route::pattern('coin', '[a-z0-9\-]+');
Route::pattern('category', '[a-z0-9\-]+');
Route::pattern('buyer', '[a-z0-9\-]+');
Route::pattern('article', '[a-z0-9\-]+');
```

## 4. ミドルウェア設計

### 4.1 共通ミドルウェア

```php
// app/Http/Kernel.php

'web' => [
    \App\Http\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \App\Http\Middleware\VerifyCsrfToken::class,
    \Illuminate\Routing\Middleware\SubstituteBindings::class,
    \App\Http\Middleware\SeoMiddleware::class, // カスタムSEOミドルウェア
    \App\Http\Middleware\ViewCountMiddleware::class, // 閲覧数記録ミドルウェア
],

'api' => [
    'throttle:api',
    \Illuminate\Routing\Middleware\SubstituteBindings::class,
    \App\Http\Middleware\CorsMiddleware::class, // CORS設定
],
```

### 4.2 カスタムミドルウェア

```php
// SEOミドルウェア
class SeoMiddleware
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        
        // 共通SEOメタ情報の設定
        View::share('defaultSeoTitle', config('app.name') . ' - 古銭価値データベース');
        View::share('defaultSeoDescription', '古銭・旧紙幣・記念硬貨の価値を地金相場と市場データで構造化したデータベース');
        
        return $response;
    }
}

// 閲覧数記録ミドルウェア
class ViewCountMiddleware
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        
        // 詳細ページの閲覧数を記録（Ajaxで非同期実行）
        if ($request->route() && in_array($request->route()->getName(), [
            'coins.show', 'articles.show', 'buyers.show'
        ])) {
            // JavaScriptで非同期実行するため、ここでは何もしない
        }
        
        return $response;
    }
}
```

## 5. URL例とレスポンス設計

### 5.1 古銭詳細ページ例

```
URL: /coins/meiji-1-yen-gold-coin-1871
Controller: CoinController@show
View: coins.show
データ: 
- 古銭詳細情報
- 最新地金換算価格
- 状態別市場価格
- おすすめ買取業者
- 関連古銭
- パンくずナビ
```

### 5.2 買取業者詳細ページ例

```
URL: /buyers/yamato-premium-coins
Controller: BuyerController@show
View: buyers.show
データ:
- 業者詳細情報
- 連絡先情報
- 得意分野（古銭リスト）
- 評価・レビュー
- 関連業者
```

### 5.3 記事詳細ページ例

```
URL: /magazine/basic/how-to-identify-meiji-gold-coins
Controller: ArticleController@show
View: articles.show
データ:
- 記事内容
- 関連記事
- カテゴリ情報
- 読了時間
- 公開日
```

## 6. パフォーマンス最適化

### 6.1 ルートキャッシュ

```bash
# 本番環境でのルートキャッシュ
php artisan route:cache
```

### 6.2 Eager Loading設定

```php
// CoinController@show例
public function show(Coin $coin)
{
    $coin->load([
        'category',
        'coinMetals.metalRates' => function($query) {
            $query->latest('rate_date')->limit(1);
        },
        'meltValues' => function($query) {
            $query->latest('calculation_date')->limit(1);
        },
        'marketPriceRecords.condition' => function($query) {
            $query->latest('record_date')->limit(5);
        },
        'expertBuyers' => function($query) {
            $query->where('buyers.is_active', true);
        }
    ]);
    
    return view('coins.show', compact('coin'));
}
```

### 6.3 キャッシュタグ設定

```php
// ルート別キャッシュタグ
Route::get('/coins/{coin:slug}', [CoinController::class, 'show'])
    ->name('coins.show')
    ->middleware('cache.headers:public;max_age=3600;etag');

Route::get('/buyers/{buyer:slug}', [BuyerController::class, 'show'])
    ->name('buyers.show')
    ->middleware('cache.headers:public;max_age=1800;etag');
```

## 7. API設計（内部利用）

### 7.1 検索API

```
GET /api/suggest/coins?q=明治
→ 古銭の検索候補を返す

GET /api/suggest/buyers?q=大黒屋
→ 買取業者の検索候補を返す
```

### 7.2 価格情報API

```
GET /api/coins/{slug}/latest-prices
→ 指定古銭の最新価格情報

GET /api/coins/{slug}/price-history?days=30
→ 指定古銭の価格推移（30日間）

GET /api/metal-rates/latest
→ 最新の金銀相場

POST /api/coins/{slug}/view
→ 閲覧数カウント（非同期）
```

## 8. エラーハンドリング

### 8.1 カスタム404ページ

```php
// 古銭が見つからない場合
Route::fallback(function () {
    return response()->view('errors.404', [
        'message' => '指定された古銭は見つかりませんでした。',
        'suggestions' => Coin::active()->popular()->limit(5)->get()
    ], 404);
});
```

### 8.2 メンテナンス画面

```php
// メンテナンス時のルーティング
if (app()->isDownForMaintenance()) {
    return response()->view('maintenance', [
        'message' => 'システムメンテナンス中です。しばらくお待ちください。'
    ], 503);
}
```

## 9. セキュリティ設定

### 9.1 レート制限

```php
// API エンドポイントのレート制限
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/api/suggest/coins', [Api\SearchController::class, 'suggestCoins']);
    Route::get('/api/suggest/buyers', [Api\SearchController::class, 'suggestBuyers']);
});

// 閲覧数更新のレート制限（厳しく設定）
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/api/coins/{coin:slug}/view', [Api\CoinController::class, 'incrementView']);
    Route::post('/api/articles/{article:slug}/view', [Api\ArticleController::class, 'incrementView']);
});
```

### 9.2 CSRF保護

```php
// POST/PUT/DELETEリクエストのCSRF保護
Route::post('*', function() {
    // CSRFトークンの検証は自動実行
})->middleware('web');
```

この設計により、SEOフレンドリーで拡張性があり、パフォーマンスも考慮したルーティングシステムを構築できます。