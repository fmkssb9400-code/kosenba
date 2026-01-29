# こせんば Controller・Service設計書

## 1. アーキテクチャ設計方針

### レイヤー構成
```
├── Controller Layer    (HTTP Request/Response処理)
├── Service Layer       (ビジネスロジック)
├── Repository Layer    (データアクセス抽象化)
└── Model Layer         (Eloquentモデル)
```

### 責務分散の原則
- **Controller**: HTTPリクエストの受信、レスポンスの返却、バリデーション
- **Service**: ビジネスロジック、複数モデルの協調処理
- **Repository**: データ取得の抽象化、複雑なクエリの集約
- **Model**: 単一モデルの処理、リレーション定義

## 2. Controller設計

### 2.1 HomeController（トップページ）

```php
<?php

namespace App\Http\Controllers;

use App\Services\HomePageService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    private HomePageService $homePageService;

    public function __construct(HomePageService $homePageService)
    {
        $this->homePageService = $homePageService;
    }

    public function index()
    {
        $data = $this->homePageService->getHomePageData();
        
        return view('home', $data);
    }
}
```

### 2.2 CoinController（古銭管理）

```php
<?php

namespace App\Http\Controllers;

use App\Models\Coin;
use App\Services\CoinService;
use App\Services\PriceService;
use App\Services\BuyerRecommendationService;
use Illuminate\Http\Request;

class CoinController extends Controller
{
    private CoinService $coinService;
    private PriceService $priceService;
    private BuyerRecommendationService $buyerService;

    public function __construct(
        CoinService $coinService,
        PriceService $priceService,
        BuyerRecommendationService $buyerService
    ) {
        $this->coinService = $coinService;
        $this->priceService = $priceService;
        $this->buyerService = $buyerService;
    }

    /**
     * 古銭一覧ページ
     */
    public function index(Request $request)
    {
        $filters = $request->only(['category', 'rarity', 'year_start', 'year_end', 'search']);
        $coins = $this->coinService->getFilteredCoins($filters);
        $categories = $this->coinService->getActiveCategories();
        
        return view('coins.index', compact('coins', 'categories', 'filters'));
    }

    /**
     * 古銭詳細ページ
     */
    public function show(Coin $coin)
    {
        // 閲覧数を非同期で増加（JavaScript側で実行）
        
        $coinData = $this->coinService->getCoinDetailData($coin);
        $priceData = $this->priceService->getLatestPriceData($coin);
        $recommendedBuyers = $this->buyerService->getRecommendedBuyers($coin);
        $relatedCoins = $this->coinService->getRelatedCoins($coin);
        
        return view('coins.show', compact(
            'coin', 
            'coinData', 
            'priceData', 
            'recommendedBuyers', 
            'relatedCoins'
        ));
    }

    /**
     * 価格推移ページ
     */
    public function prices(Coin $coin)
    {
        $priceHistory = $this->priceService->getPriceHistory($coin);
        $meltValueHistory = $this->priceService->getMeltValueHistory($coin);
        
        return view('coins.prices', compact('coin', 'priceHistory', 'meltValueHistory'));
    }

    /**
     * 地金換算ページ
     */
    public function meltValue(Coin $coin)
    {
        $meltData = $this->priceService->getCurrentMeltValue($coin);
        $metalRates = $this->priceService->getCurrentMetalRates();
        
        return view('coins.melt-value', compact('coin', 'meltData', 'metalRates'));
    }

    /**
     * 古銭別おすすめ買取業者ページ
     */
    public function buyers(Coin $coin)
    {
        $buyers = $this->buyerService->getAllBuyersForCoin($coin);
        
        return view('coins.buyers', compact('coin', 'buyers'));
    }
}
```

### 2.3 BuyerController（買取業者）

```php
<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Services\BuyerService;
use Illuminate\Http\Request;

class BuyerController extends Controller
{
    private BuyerService $buyerService;

    public function __construct(BuyerService $buyerService)
    {
        $this->buyerService = $buyerService;
    }

    /**
     * 買取業者一覧ページ
     */
    public function index(Request $request)
    {
        $filters = $request->only(['company_type', 'search', 'area']);
        $buyers = $this->buyerService->getFilteredBuyers($filters);
        $featuredBuyers = $this->buyerService->getFeaturedBuyers();
        
        return view('buyers.index', compact('buyers', 'featuredBuyers', 'filters'));
    }

    /**
     * 買取業者詳細ページ
     */
    public function show(Buyer $buyer)
    {
        $buyerData = $this->buyerService->getBuyerDetailData($buyer);
        $expertiseCoins = $this->buyerService->getExpertiseCoins($buyer);
        $relatedBuyers = $this->buyerService->getRelatedBuyers($buyer);
        
        return view('buyers.show', compact('buyer', 'buyerData', 'expertiseCoins', 'relatedBuyers'));
    }
}
```

### 2.4 ArticleController（記事管理）

```php
<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleService;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    private ArticleService $articleService;

    public function __construct(ArticleService $articleService)
    {
        $this->articleService = $articleService;
    }

    /**
     * 記事一覧ページ
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search']);
        $articles = $this->articleService->getPublishedArticles($filters);
        $categories = $this->articleService->getArticleCategories();
        $featuredArticles = $this->articleService->getFeaturedArticles();
        
        return view('articles.index', compact('articles', 'categories', 'featuredArticles', 'filters'));
    }

    /**
     * カテゴリ別記事一覧
     */
    public function category(Request $request, $category)
    {
        $articles = $this->articleService->getArticlesByCategory($category);
        $categoryInfo = $this->articleService->getCategoryInfo($category);
        
        return view('articles.category', compact('articles', 'category', 'categoryInfo'));
    }

    /**
     * 記事詳細ページ
     */
    public function show(Article $article)
    {
        $relatedArticles = $this->articleService->getRelatedArticles($article);
        $popularArticles = $this->articleService->getPopularArticles();
        
        return view('articles.show', compact('article', 'relatedArticles', 'popularArticles'));
    }
}
```

### 2.5 API Controllers

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coin;
use App\Services\CoinService;
use App\Services\PriceService;
use Illuminate\Http\Request;

class CoinController extends Controller
{
    private CoinService $coinService;
    private PriceService $priceService;

    public function __construct(CoinService $coinService, PriceService $priceService)
    {
        $this->coinService = $coinService;
        $this->priceService = $priceService;
    }

    /**
     * 最新価格情報API
     */
    public function latestPrices(Coin $coin)
    {
        $prices = $this->priceService->getLatestPriceData($coin);
        
        return response()->json($prices);
    }

    /**
     * 価格履歴API
     */
    public function priceHistory(Request $request, Coin $coin)
    {
        $days = $request->input('days', 30);
        $history = $this->priceService->getPriceHistory($coin, $days);
        
        return response()->json($history);
    }

    /**
     * 閲覧数増加API
     */
    public function incrementView(Coin $coin)
    {
        $this->coinService->incrementViewCount($coin);
        
        return response()->json(['success' => true]);
    }
}

class SearchController extends Controller
{
    private CoinService $coinService;
    private BuyerService $buyerService;

    /**
     * 古銭検索サジェスト
     */
    public function suggestCoins(Request $request)
    {
        $query = $request->input('q');
        $suggestions = $this->coinService->getSearchSuggestions($query);
        
        return response()->json($suggestions);
    }

    /**
     * 買取業者検索サジェスト
     */
    public function suggestBuyers(Request $request)
    {
        $query = $request->input('q');
        $suggestions = $this->buyerService->getSearchSuggestions($query);
        
        return response()->json($suggestions);
    }
}
```

## 3. Service設計

### 3.1 CoinService（古銭サービス）

```php
<?php

namespace App\Services;

use App\Models\Coin;
use App\Models\Category;
use App\Repositories\CoinRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CoinService
{
    private CoinRepository $coinRepository;

    public function __construct(CoinRepository $coinRepository)
    {
        $this->coinRepository = $coinRepository;
    }

    /**
     * フィルタ条件に基づく古銭一覧取得
     */
    public function getFilteredCoins(array $filters): LengthAwarePaginator
    {
        return $this->coinRepository->getFilteredCoins($filters);
    }

    /**
     * 古銭詳細データ取得
     */
    public function getCoinDetailData(Coin $coin): array
    {
        return [
            'specifications' => $this->getSpecifications($coin),
            'metalComposition' => $this->getMetalComposition($coin),
            'historicalContext' => $this->getHistoricalContext($coin),
            'identificationTips' => $this->getIdentificationTips($coin),
        ];
    }

    /**
     * 関連古銭取得
     */
    public function getRelatedCoins(Coin $coin, int $limit = 5): Collection
    {
        return $this->coinRepository->getRelatedCoins($coin, $limit);
    }

    /**
     * アクティブカテゴリ一覧取得
     */
    public function getActiveCategories(): Collection
    {
        return Category::active()->ordered()->get();
    }

    /**
     * 検索サジェスト取得
     */
    public function getSearchSuggestions(string $query, int $limit = 10): array
    {
        $coins = $this->coinRepository->searchCoins($query, $limit);
        
        return $coins->map(function ($coin) {
            return [
                'id' => $coin->id,
                'name' => $coin->name,
                'slug' => $coin->slug,
                'category' => $coin->category->name,
                'year_range' => $coin->year_range,
            ];
        })->toArray();
    }

    /**
     * 閲覧数増加
     */
    public function incrementViewCount(Coin $coin): void
    {
        $coin->incrementViewCount();
    }

    /**
     * 人気古銭取得
     */
    public function getPopularCoins(int $limit = 10): Collection
    {
        return $this->coinRepository->getPopularCoins($limit);
    }

    /**
     * 新着古銭取得
     */
    public function getLatestCoins(int $limit = 10): Collection
    {
        return $this->coinRepository->getLatestCoins($limit);
    }

    /**
     * 古銭仕様データ整形
     */
    private function getSpecifications(Coin $coin): array
    {
        return [
            '発行年' => $coin->year_range,
            '額面' => $coin->denomination,
            '時代' => $coin->era,
            '材質' => $coin->material,
            '重量' => $coin->weight_grams ? $coin->weight_grams . 'g' : null,
            '直径' => $coin->diameter_mm ? $coin->diameter_mm . 'mm' : null,
            '発行枚数' => $coin->mintage ? number_format($coin->mintage) . '枚' : null,
            '希少度' => $coin->rarity_rank,
        ];
    }

    /**
     * 地金組成データ取得
     */
    private function getMetalComposition(Coin $coin): array
    {
        return $coin->activeCoinMetals->map(function ($metal) {
            return [
                'metal' => $metal->metal_name,
                'purity' => $metal->purity_display,
                'weight' => $metal->weight_display,
                'pure_weight' => $metal->pure_weight_display,
            ];
        })->toArray();
    }

    /**
     * 歴史的背景データ取得
     */
    private function getHistoricalContext(Coin $coin): ?array
    {
        if (!$coin->historical_note) {
            return null;
        }

        return [
            'content' => $coin->historical_note,
            'era_context' => $this->getEraContext($coin->era),
        ];
    }

    /**
     * 識別ポイントデータ取得
     */
    private function getIdentificationTips(Coin $coin): ?array
    {
        if (!$coin->identification_tips) {
            return null;
        }

        return [
            'content' => $coin->identification_tips,
            'images' => $this->getIdentificationImages($coin),
        ];
    }

    /**
     * 時代背景情報取得
     */
    private function getEraContext(string $era): array
    {
        // 時代別の背景情報を返す
        return match($era) {
            '明治' => [
                'period' => '1868-1912年',
                'context' => '近代化に伴う貨幣制度改革',
            ],
            '大正' => [
                'period' => '1912-1926年',
                'context' => '第一次世界大戦の影響',
            ],
            '昭和' => [
                'period' => '1926-1989年',
                'context' => '戦前・戦中・戦後の変遷',
            ],
            default => []
        };
    }

    /**
     * 識別用画像取得
     */
    private function getIdentificationImages(Coin $coin): array
    {
        // 識別用の画像URLを返す
        return [];
    }
}
```

### 3.2 PriceService（価格サービス）

```php
<?php

namespace App\Services;

use App\Models\Coin;
use App\Models\MetalRate;
use App\Models\MeltValue;
use App\Models\MarketPriceRecord;
use App\Repositories\PriceRepository;
use Carbon\Carbon;

class PriceService
{
    private PriceRepository $priceRepository;

    public function __construct(PriceRepository $priceRepository)
    {
        $this->priceRepository = $priceRepository;
    }

    /**
     * 最新価格データ取得
     */
    public function getLatestPriceData(Coin $coin): array
    {
        $meltValue = $this->getLatestMeltValue($coin);
        $marketPrices = $this->getLatestMarketPrices($coin);
        $metalRates = $this->getCurrentMetalRates();

        return [
            'melt_value' => $meltValue,
            'market_prices' => $marketPrices,
            'metal_rates' => $metalRates,
            'price_comparison' => $this->comparePrices($meltValue, $marketPrices),
        ];
    }

    /**
     * 最新地金換算値取得
     */
    public function getLatestMeltValue(Coin $coin): ?array
    {
        $meltValue = MeltValue::getLatestForCoin($coin->id);
        
        if (!$meltValue) {
            // リアルタイム計算
            $meltValue = $this->calculateCurrentMeltValue($coin);
        }

        return $meltValue ? [
            'total' => $meltValue->formatted_total_value,
            'breakdown' => $meltValue->metal_values,
            'calculation_date' => $meltValue->calculation_date->format('Y-m-d'),
            'change_rate' => $meltValue->change_rate,
        ] : null;
    }

    /**
     * 最新市場価格取得
     */
    public function getLatestMarketPrices(Coin $coin): array
    {
        $prices = MarketPriceRecord::getLatestPricesForCoin($coin->id);
        
        return $prices->map(function ($price) {
            return [
                'condition' => $price->condition->name,
                'condition_code' => $price->condition->code,
                'price_range' => $price->price_range,
                'reference_price' => $price->getReferencePrice(),
                'sample_count' => $price->sample_count,
                'reliability' => $price->reliability_rank,
                'change_rate' => $price->change_rate,
                'record_date' => $price->record_date->format('Y-m-d'),
            ];
        })->toArray();
    }

    /**
     * 現在の金銀相場取得
     */
    public function getCurrentMetalRates(): array
    {
        $rates = MetalRate::getAllLatestRates();
        
        return $rates->map(function ($rate) {
            return [
                'metal' => $rate->metal_name,
                'rate_per_gram' => $rate->rate_per_gram,
                'formatted_rate' => '¥' . number_format($rate->rate_per_gram, 0) . '/g',
                'change_rate' => $rate->change_rate,
                'rate_date' => $rate->rate_date->format('Y-m-d'),
            ];
        })->toArray();
    }

    /**
     * 価格推移データ取得
     */
    public function getPriceHistory(Coin $coin, int $days = 30): array
    {
        return [
            'market_prices' => $this->getMarketPriceHistory($coin, $days),
            'melt_values' => $this->getMeltValueHistory($coin, $days),
        ];
    }

    /**
     * 地金換算履歴取得
     */
    public function getMeltValueHistory(Coin $coin, int $days = 30): array
    {
        $history = MeltValue::getPriceHistoryForCoin($coin->id, $days);
        
        return $history->map(function ($value) {
            return [
                'date' => $value->calculation_date->format('Y-m-d'),
                'total_value' => $value->total_value_yen,
                'gold_value' => $value->gold_value_yen,
                'silver_value' => $value->silver_value_yen,
                'platinum_value' => $value->platinum_value_yen,
            ];
        })->toArray();
    }

    /**
     * 市場価格履歴取得
     */
    private function getMarketPriceHistory(Coin $coin, int $days): array
    {
        // 各状態別の価格履歴を取得
        $conditions = $coin->marketPriceRecords()
            ->select('condition_id')
            ->distinct()
            ->with('condition')
            ->get();

        $history = [];
        foreach ($conditions as $record) {
            $conditionHistory = MarketPriceRecord::getPriceHistory(
                $coin->id, 
                $record->condition_id, 
                $days
            );
            
            $history[$record->condition->name] = $conditionHistory->map(function ($price) {
                return [
                    'date' => $price->record_date->format('Y-m-d'),
                    'price_min' => $price->price_min,
                    'price_max' => $price->price_max,
                    'price_average' => $price->price_average,
                ];
            })->toArray();
        }

        return $history;
    }

    /**
     * 現在の地金換算値を計算
     */
    public function calculateCurrentMeltValue(Coin $coin): ?MeltValue
    {
        $today = Carbon::today();
        $totalValue = 0;
        $metalValues = [
            'gold' => 0,
            'silver' => 0,
            'platinum' => 0,
            'copper' => 0,
        ];

        foreach ($coin->activeCoinMetals as $metal) {
            $value = $metal->getCurrentMeltValue();
            if ($value) {
                $metalValues[$metal->metal_type] = $value;
                $totalValue += $value;
            }
        }

        if ($totalValue > 0) {
            return MeltValue::create([
                'coin_id' => $coin->id,
                'calculation_date' => $today,
                'total_value_yen' => $totalValue,
                'gold_value_yen' => $metalValues['gold'],
                'silver_value_yen' => $metalValues['silver'],
                'platinum_value_yen' => $metalValues['platinum'],
                'copper_value_yen' => $metalValues['copper'],
            ]);
        }

        return null;
    }

    /**
     * 価格比較データ生成
     */
    private function comparePrices(?array $meltValue, array $marketPrices): array
    {
        if (!$meltValue || empty($marketPrices)) {
            return [];
        }

        $comparison = [];
        $meltValueAmount = $meltValue['total'] ?? 0;

        foreach ($marketPrices as $marketPrice) {
            $referencePrice = $marketPrice['reference_price'] ?? 0;
            if ($referencePrice > 0 && $meltValueAmount > 0) {
                $ratio = $referencePrice / $meltValueAmount;
                $comparison[$marketPrice['condition']] = [
                    'ratio' => round($ratio, 2),
                    'difference' => $referencePrice - $meltValueAmount,
                    'percentage' => round((($referencePrice - $meltValueAmount) / $meltValueAmount) * 100, 1),
                ];
            }
        }

        return $comparison;
    }

    /**
     * 相場更新処理
     */
    public function updateMetalRates(): void
    {
        // 外部APIから相場取得して更新
        // この処理は別途実装
    }
}
```

### 3.3 BuyerRecommendationService（買取業者推奨サービス）

```php
<?php

namespace App\Services;

use App\Models\Coin;
use App\Models\Buyer;
use App\Models\CoinBuyerStrength;
use App\Repositories\BuyerRepository;
use Illuminate\Support\Collection;

class BuyerRecommendationService
{
    private BuyerRepository $buyerRepository;

    public function __construct(BuyerRepository $buyerRepository)
    {
        $this->buyerRepository = $buyerRepository;
    }

    /**
     * 推奨買取業者取得
     */
    public function getRecommendedBuyers(Coin $coin, int $limit = 5): Collection
    {
        $buyers = $this->buyerRepository->getBuyersForCoin($coin->id, $limit);
        
        return $buyers->map(function ($buyer) use ($coin) {
            $strength = $buyer->getStrengthForCoin($coin->id);
            
            return [
                'buyer' => $buyer,
                'strength_level' => $strength?->strength_level,
                'strength_name' => $strength?->strength_level_name,
                'specialization_note' => $strength?->specialization_note,
                'recommendation_score' => $strength?->recommendation_score ?? 0,
                'trust_score' => $buyer->trust_score,
                'overall_score' => $this->calculateOverallScore($buyer, $strength),
            ];
        })->sortByDesc('overall_score');
    }

    /**
     * 指定古銭の全買取業者取得
     */
    public function getAllBuyersForCoin(Coin $coin): Collection
    {
        return $this->buyerRepository->getAllBuyersForCoin($coin->id);
    }

    /**
     * 買取業者の総合スコア計算
     */
    private function calculateOverallScore(Buyer $buyer, ?CoinBuyerStrength $strength): int
    {
        $baseScore = $buyer->trust_score; // 0-100
        $strengthBonus = $strength ? $strength->recommendation_score : 0; // 0-100
        
        // 重み付け平均
        return round(($baseScore * 0.4) + ($strengthBonus * 0.6));
    }
}
```

### 3.4 ArticleService（記事サービス）

```php
<?php

namespace App\Services;

use App\Models\Article;
use App\Repositories\ArticleRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ArticleService
{
    private ArticleRepository $articleRepository;

    public function __construct(ArticleRepository $articleRepository)
    {
        $this->articleRepository = $articleRepository;
    }

    /**
     * 公開済み記事一覧取得
     */
    public function getPublishedArticles(array $filters = []): LengthAwarePaginator
    {
        return $this->articleRepository->getPublishedArticles($filters);
    }

    /**
     * カテゴリ別記事取得
     */
    public function getArticlesByCategory(string $category): LengthAwarePaginator
    {
        return $this->articleRepository->getArticlesByCategory($category);
    }

    /**
     * 注目記事取得
     */
    public function getFeaturedArticles(int $limit = 5): Collection
    {
        return $this->articleRepository->getFeaturedArticles($limit);
    }

    /**
     * 人気記事取得
     */
    public function getPopularArticles(int $limit = 5): Collection
    {
        return Article::getPopularArticles($limit);
    }

    /**
     * 関連記事取得
     */
    public function getRelatedArticles(Article $article, int $limit = 5): Collection
    {
        return $article->getRelatedArticles($limit);
    }

    /**
     * 記事カテゴリ一覧取得
     */
    public function getArticleCategories(): array
    {
        return [
            'basic' => '古銭基礎知識',
            'history' => '古銭の歴史',
            'guide' => '買取ガイド',
            'market' => '相場情報',
            'identification' => '鑑定・識別',
            'news' => 'ニュース',
        ];
    }

    /**
     * カテゴリ情報取得
     */
    public function getCategoryInfo(string $category): array
    {
        $categories = $this->getArticleCategories();
        
        return [
            'name' => $categories[$category] ?? $category,
            'description' => $this->getCategoryDescription($category),
        ];
    }

    /**
     * カテゴリ説明取得
     */
    private function getCategoryDescription(string $category): string
    {
        return match($category) {
            'basic' => '古銭収集の基礎知識から専門的な情報まで',
            'history' => '日本の貨幣の歴史と背景',
            'guide' => '買取時の注意点とコツ',
            'market' => '相場動向と価格分析',
            'identification' => '真贋鑑定と価値判定',
            'news' => '古銭業界の最新ニュース',
            default => ''
        };
    }
}
```

## 4. Repository設計（データアクセス層）

### 4.1 CoinRepository

```php
<?php

namespace App\Repositories;

use App\Models\Coin;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CoinRepository
{
    /**
     * フィルタ条件での古銭検索
     */
    public function getFilteredCoins(array $filters): LengthAwarePaginator
    {
        $query = Coin::with(['category'])
            ->active();

        if (!empty($filters['category'])) {
            $query->byCategory($filters['category']);
        }

        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (!empty($filters['rarity'])) {
            $rarity = explode('-', $filters['rarity']);
            $query->byRarity($rarity[0] ?? null, $rarity[1] ?? null);
        }

        if (!empty($filters['year_start']) || !empty($filters['year_end'])) {
            $query->byYear($filters['year_start'] ?? null, $filters['year_end'] ?? null);
        }

        return $query->orderBy('view_count', 'desc')
            ->paginate(24);
    }

    /**
     * 関連古銭取得
     */
    public function getRelatedCoins(Coin $coin, int $limit): Collection
    {
        return Coin::where('id', '!=', $coin->id)
            ->where(function ($query) use ($coin) {
                $query->where('category_id', $coin->category_id)
                      ->orWhere('era', $coin->era)
                      ->orWhere('rarity_score', $coin->rarity_score);
            })
            ->active()
            ->orderBy('view_count', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * 人気古銭取得
     */
    public function getPopularCoins(int $limit): Collection
    {
        return Coin::active()
            ->popular()
            ->limit($limit)
            ->get();
    }

    /**
     * 新着古銭取得
     */
    public function getLatestCoins(int $limit): Collection
    {
        return Coin::active()
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * 古銭検索
     */
    public function searchCoins(string $query, int $limit): Collection
    {
        return Coin::active()
            ->search($query)
            ->with('category')
            ->limit($limit)
            ->get();
    }
}
```

## 5. Form Request設計（バリデーション）

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CoinSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => 'nullable|exists:categories,id',
            'search' => 'nullable|string|max:100',
            'rarity' => 'nullable|string|regex:/^\d+(-\d+)?$/',
            'year_start' => 'nullable|integer|min:1600|max:2100',
            'year_end' => 'nullable|integer|min:1600|max:2100|gte:year_start',
        ];
    }

    public function messages(): array
    {
        return [
            'year_end.gte' => '終了年は開始年以降を指定してください',
        ];
    }
}
```

この設計により、責務が明確に分離され、保守性と拡張性の高いアプリケーションを構築できます。