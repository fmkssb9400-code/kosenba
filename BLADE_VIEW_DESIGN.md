# こせんば Blade画面構成設計書

## 1. 全体設計方針

### SEO最適化重視
- 構造化データ（JSON-LD）の実装
- セマンティックHTMLの使用
- パフォーマンス最適化（Lazy Loading等）
- モバイルファースト設計

### デザインフレームワーク
- **CSS**: Tailwind CSS
- **JS**: Alpine.js（軽量リアクティブ）
- **アイコン**: Heroicons
- **フォント**: 日本語対応Webフォント

## 2. レイアウト構造

### 2.1 ベースレイアウト（app.blade.php）

```blade
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- SEOメタタグ -->
    <title>{{ $seoTitle ?? config('app.name') }}</title>
    <meta name="description" content="{{ $seoDescription ?? 'デフォルト説明' }}">
    <meta name="keywords" content="{{ $seoKeywords ?? '' }}">
    
    <!-- OGP -->
    <meta property="og:title" content="{{ $seoTitle ?? config('app.name') }}">
    <meta property="og:description" content="{{ $seoDescription ?? 'デフォルト説明' }}">
    <meta property="og:image" content="{{ $ogImage ?? asset('images/default-og.jpg') }}">
    <meta property="og:url" content="{{ request()->url() }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    
    <!-- 構造化データ -->
    @stack('structured-data')
    
    <!-- CSS -->
    @vite(['resources/css/app.css'])
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
</head>

<body class="bg-gray-50 text-gray-900">
    <!-- ヘッダー -->
    @include('layouts.header')
    
    <!-- パンくずナビ -->
    @include('layouts.breadcrumb')
    
    <!-- メインコンテンツ -->
    <main class="min-h-screen">
        @yield('content')
    </main>
    
    <!-- フッター -->
    @include('layouts.footer')
    
    <!-- JavaScript -->
    @vite(['resources/js/app.js'])
    @stack('scripts')
    
    <!-- 閲覧数カウント（非同期） -->
    @stack('view-counter')
</body>
</html>
```

### 2.2 ヘッダー（layouts/header.blade.php）

```blade
<header class="bg-white shadow-sm border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <!-- ロゴ -->
            <div class="flex-shrink-0">
                <a href="{{ route('home') }}" class="flex items-center">
                    <img class="h-8 w-auto" src="{{ asset('images/logo.svg') }}" alt="こせんば">
                    <span class="ml-2 text-xl font-bold text-blue-600">こせんば</span>
                </a>
            </div>
            
            <!-- ナビゲーション -->
            <nav class="hidden md:flex space-x-8">
                <a href="{{ route('coins.index') }}" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                    古銭データベース
                </a>
                <a href="{{ route('categories.index') }}" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                    カテゴリ
                </a>
                <a href="{{ route('buyers.index') }}" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                    買取業者
                </a>
                <a href="{{ route('articles.index') }}" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">
                    記事・コラム
                </a>
            </nav>
            
            <!-- 検索ボックス -->
            <div class="flex-1 flex justify-center px-2 lg:ml-6 lg:justify-end">
                <div class="max-w-lg w-full lg:max-w-xs">
                    <label for="search" class="sr-only">検索</label>
                    <div class="relative" x-data="searchSuggest()">
                        <input type="text" 
                               name="search" 
                               id="search"
                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="古銭名で検索..."
                               x-model="query"
                               @input.debounce.500ms="getSuggestions()">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        
                        <!-- 検索サジェスト -->
                        <div x-show="suggestions.length > 0" 
                             class="absolute mt-1 w-full bg-white shadow-lg rounded-md py-1 z-50"
                             x-cloak>
                            <template x-for="suggestion in suggestions" :key="suggestion.id">
                                <a :href="'/coins/' + suggestion.slug" 
                                   class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <span x-text="suggestion.name"></span>
                                    <span class="text-xs text-gray-500" x-text="'(' + suggestion.category + ')'"></span>
                                </a>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- モバイルメニューボタン -->
            <div class="md:hidden">
                <button type="button" class="text-gray-700 hover:text-blue-600" @click="mobileMenuOpen = !mobileMenuOpen">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</header>
```

## 3. 古銭詳細ページ設計（coins/show.blade.php）

```blade
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- メインコンテンツ（左カラム） -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- 古銭基本情報 -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- 画像エリア -->
                    <div class="space-y-4">
                        <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden">
                            @if($coin->main_image_url)
                                <img src="{{ $coin->main_image_url }}" 
                                     alt="{{ $coin->name }}" 
                                     class="w-full h-full object-cover"
                                     loading="eager">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-gray-400">
                                    <svg class="w-24 h-24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            @endif
                        </div>
                        
                        <!-- サムネイル（将来的に複数画像対応） -->
                        <div class="flex space-x-2">
                            <!-- 追加画像のサムネイル表示予定 -->
                        </div>
                    </div>
                    
                    <!-- 基本情報 -->
                    <div class="space-y-4">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900">{{ $coin->name }}</h1>
                            <p class="text-lg text-gray-600 mt-2">{{ $coin->category->name }}</p>
                        </div>
                        
                        <!-- 希少度バッジ -->
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium 
                                         {{ $coin->rarity_score >= 7 ? 'bg-purple-100 text-purple-800' : 
                                            ($coin->rarity_score >= 5 ? 'bg-yellow-100 text-yellow-800' : 
                                             'bg-green-100 text-green-800') }}">
                                {{ $coin->rarity_rank }}
                            </span>
                            <span class="text-sm text-gray-500">希少度: {{ $coin->rarity_score }}/10</span>
                        </div>
                        
                        <!-- 仕様テーブル -->
                        <div class="border border-gray-200 rounded-lg overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($coinData['specifications'] as $key => $value)
                                        @if($value)
                                        <tr>
                                            <td class="px-4 py-3 text-sm font-medium text-gray-500 bg-gray-50 w-1/3">{{ $key }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-900">{{ $value }}</td>
                                        </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- アクションボタン -->
                        <div class="flex space-x-4">
                            <a href="{{ route('coins.prices', $coin) }}" 
                               class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg text-center hover:bg-blue-700 transition-colors">
                                価格推移を見る
                            </a>
                            <a href="{{ route('coins.buyers', $coin) }}" 
                               class="flex-1 bg-green-600 text-white px-4 py-2 rounded-lg text-center hover:bg-green-700 transition-colors">
                                買取業者を探す
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 価格情報 -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">価格情報</h2>
                
                <!-- 地金換算価格 -->
                @if($priceData['melt_value'])
                <div class="mb-8 p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                    <h3 class="text-lg font-semibold text-yellow-800 mb-3 flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        地金換算価格（参考）
                    </h3>
                    <div class="text-3xl font-bold text-yellow-900">{{ $priceData['melt_value']['total'] }}</div>
                    <p class="text-sm text-yellow-700 mt-1">{{ $priceData['melt_value']['calculation_date'] }}時点</p>
                    
                    <!-- 地金内訳 -->
                    <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                        @foreach($priceData['melt_value']['breakdown'] as $metal => $data)
                            @if($data['value'] > 0)
                            <div class="text-center p-2 bg-white rounded border">
                                <div class="text-xs text-gray-600">{{ $data['name'] }}</div>
                                <div class="font-semibold">{{ $data['formatted'] }}</div>
                                <div class="text-xs text-gray-500">{{ $data['percentage'] }}%</div>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif
                
                <!-- 市場価格 -->
                @if(!empty($priceData['market_prices']))
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">市場参考価格</h3>
                    <div class="space-y-3">
                        @foreach($priceData['market_prices'] as $price)
                        <div class="flex justify-between items-center p-4 border border-gray-200 rounded-lg">
                            <div>
                                <div class="font-medium">{{ $price['condition'] }}</div>
                                <div class="text-sm text-gray-600">
                                    サンプル: {{ $price['sample_count'] }}件 
                                    <span class="ml-2 px-2 py-1 rounded text-xs 
                                               {{ $price['reliability'] === '高' ? 'bg-green-100 text-green-800' : 
                                                  ($price['reliability'] === '中' ? 'bg-yellow-100 text-yellow-800' : 
                                                   'bg-gray-100 text-gray-800') }}">
                                        信頼度{{ $price['reliability'] }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold">{{ $price['price_range'] }}</div>
                                @if($price['change_rate'])
                                <div class="text-sm {{ $price['change_rate'] > 0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $price['change_rate'] > 0 ? '+' : '' }}{{ $price['change_rate'] }}%
                                </div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                
                <!-- 注意書き -->
                <div class="mt-6 p-3 bg-gray-50 rounded-lg text-xs text-gray-600">
                    ※ 価格は参考値であり、実際の取引価格を保証するものではありません。<br>
                    ※ 地金換算価格は金属相場に基づく理論値です。<br>
                    ※ 実際の価格は保存状態、希少性、市場動向により大きく変動します。
                </div>
            </div>
            
            <!-- 詳細説明 -->
            @if($coin->description)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">詳細説明</h2>
                <div class="prose max-w-none text-gray-700">
                    {!! nl2br(e($coin->description)) !!}
                </div>
            </div>
            @endif
            
            <!-- 地金組成 -->
            @if(!empty($coinData['metalComposition']))
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">地金組成</h2>
                <div class="space-y-3">
                    @foreach($coinData['metalComposition'] as $metal)
                    <div class="flex justify-between items-center p-3 border border-gray-200 rounded">
                        <div>
                            <span class="font-medium">{{ $metal['metal'] }}</span>
                            <span class="text-gray-600 ml-2">品位: {{ $metal['purity'] }}</span>
                        </div>
                        <div class="text-right text-sm">
                            <div>重量: {{ $metal['weight'] }}</div>
                            <div class="text-gray-600">純重量: {{ $metal['pure_weight'] }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
            
            <!-- 歴史的背景 -->
            @if($coinData['historicalContext'])
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">歴史的背景</h2>
                <div class="prose max-w-none text-gray-700">
                    {!! nl2br(e($coinData['historicalContext']['content'])) !!}
                </div>
                @if($coinData['historicalContext']['era_context'])
                <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                    <h4 class="font-semibold text-blue-900">{{ $coin->era }}時代（{{ $coinData['historicalContext']['era_context']['period'] }}）</h4>
                    <p class="text-blue-800 text-sm mt-1">{{ $coinData['historicalContext']['era_context']['context'] }}</p>
                </div>
                @endif
            </div>
            @endif
            
            <!-- 識別ポイント -->
            @if($coinData['identificationTips'])
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">識別ポイント</h2>
                <div class="prose max-w-none text-gray-700">
                    {!! nl2br(e($coinData['identificationTips']['content'])) !!}
                </div>
            </div>
            @endif
            
        </div>
        
        <!-- サイドバー（右カラム） -->
        <div class="space-y-6">
            
            <!-- おすすめ買取業者 -->
            @if(!empty($recommendedBuyers))
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-xl font-bold text-gray-900 mb-4">おすすめ買取業者</h3>
                <div class="space-y-4">
                    @foreach($recommendedBuyers->take(3) as $buyerData)
                    <div class="border border-gray-200 rounded-lg p-4">
                        <div class="flex justify-between items-start mb-2">
                            <h4 class="font-semibold text-gray-900">{{ $buyerData['buyer']->name }}</h4>
                            <span class="text-xs px-2 py-1 rounded {{ 
                                $buyerData['strength_level'] === 'expert' ? 'bg-purple-100 text-purple-800' : 
                                ($buyerData['strength_level'] === 'high' ? 'bg-blue-100 text-blue-800' : 
                                 'bg-green-100 text-green-800') 
                            }}">
                                {{ $buyerData['strength_name'] }}
                            </span>
                        </div>
                        @if($buyerData['specialization_note'])
                        <p class="text-sm text-gray-600 mb-2">{{ $buyerData['specialization_note'] }}</p>
                        @endif
                        <div class="flex justify-between items-center text-xs text-gray-500">
                            <span>総合スコア: {{ $buyerData['overall_score'] }}/100</span>
                            <a href="{{ route('buyers.show', $buyerData['buyer']) }}" class="text-blue-600 hover:text-blue-700">詳細を見る</a>
                        </div>
                    </div>
                    @endforeach
                </div>
                <div class="mt-4">
                    <a href="{{ route('coins.buyers', $coin) }}" 
                       class="block w-full text-center bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition-colors">
                        すべての買取業者を見る
                    </a>
                </div>
            </div>
            @endif
            
            <!-- 現在の金銀相場 -->
            @if(!empty($priceData['metal_rates']))
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-xl font-bold text-gray-900 mb-4">現在の地金相場</h3>
                <div class="space-y-2">
                    @foreach($priceData['metal_rates'] as $rate)
                    <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-b-0">
                        <span class="font-medium">{{ $rate['metal'] }}</span>
                        <div class="text-right">
                            <div class="font-semibold">{{ $rate['formatted_rate'] }}</div>
                            @if($rate['change_rate'])
                            <div class="text-xs {{ $rate['change_rate'] > 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $rate['change_rate'] > 0 ? '+' : '' }}{{ $rate['change_rate'] }}%
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                <p class="text-xs text-gray-500 mt-3">
                    最終更新: {{ $priceData['metal_rates'][0]['rate_date'] ?? '' }}
                </p>
            </div>
            @endif
            
            <!-- 関連古銭 -->
            @if(!empty($relatedCoins) && $relatedCoins->count() > 0)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-xl font-bold text-gray-900 mb-4">関連古銭</h3>
                <div class="space-y-3">
                    @foreach($relatedCoins as $related)
                    <a href="{{ route('coins.show', $related) }}" 
                       class="block border border-gray-200 rounded-lg p-3 hover:bg-gray-50 transition-colors">
                        <div class="flex items-center space-x-3">
                            @if($related->main_image_url)
                            <img src="{{ $related->main_image_url }}" 
                                 alt="{{ $related->name }}" 
                                 class="w-12 h-12 object-cover rounded"
                                 loading="lazy">
                            @else
                            <div class="w-12 h-12 bg-gray-100 rounded flex items-center justify-center">
                                <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <h4 class="text-sm font-medium text-gray-900 truncate">{{ $related->name }}</h4>
                                <p class="text-xs text-gray-500">{{ $related->category->name }}</p>
                            </div>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
            
            <!-- 注意事項 -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <h4 class="font-semibold text-yellow-800 mb-2">ご注意ください</h4>
                <ul class="text-sm text-yellow-700 space-y-1">
                    <li>• 価格情報は参考値です</li>
                    <li>• 実際の価値は専門家による鑑定が必要です</li>
                    <li>• 偽物や類似品にご注意ください</li>
                    <li>• 売却前には複数業者での査定をお勧めします</li>
                </ul>
            </div>
            
        </div>
    </div>
</div>

<!-- 構造化データ（JSON-LD） -->
@push('structured-data')
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "Product",
    "name": "{{ $coin->name }}",
    "description": "{{ $coin->display_description }}",
    "category": "{{ $coin->category->name }}",
    "brand": {
        "@type": "Brand",
        "name": "{{ config('app.name') }}"
    },
    "offers": {
        "@type": "AggregateOffer",
        "priceCurrency": "JPY",
        "lowPrice": "{{ $priceData['market_prices'][0]['reference_price'] ?? 0 }}",
        "highPrice": "{{ collect($priceData['market_prices'])->max('reference_price') ?? 0 }}",
        "offerCount": "{{ count($priceData['market_prices']) }}"
    },
    "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "{{ $coin->rarity_score }}",
        "bestRating": "10",
        "worstRating": "1"
    },
    "url": "{{ route('coins.show', $coin) }}",
    @if($coin->main_image_url)
    "image": "{{ $coin->main_image_url }}",
    @endif
    "additionalProperty": [
        @foreach($coinData['specifications'] as $key => $value)
            @if($value)
            {
                "@type": "PropertyValue",
                "name": "{{ $key }}",
                "value": "{{ $value }}"
            }{{ !$loop->last ? ',' : '' }}
            @endif
        @endforeach
    ]
}
</script>
@endpush

<!-- 閲覧数カウント -->
@push('view-counter')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 5秒後に閲覧数をカウント（ボット対策）
    setTimeout(function() {
        fetch('/api/coins/{{ $coin->slug }}/view', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        }).catch(function(error) {
            console.log('View count error:', error);
        });
    }, 5000);
});
</script>
@endpush

@endsection

<!-- SEO設定 -->
@php
    $seoTitle = $coin->display_title . ' - 価格・価値・買取相場 | ' . config('app.name');
    $seoDescription = $coin->display_description ?: ($coin->name . 'の価格、地金換算価値、買取相場、歴史的価値について詳しく解説。最新の市場価格と信頼できる買取業者情報を提供しています。');
    $seoKeywords = $coin->seo_keywords ?: ($coin->name . ',古銭,価格,買取,相場,' . $coin->category->name . ',' . $coin->era);
    $ogImage = $coin->main_image_url ?: asset('images/default-coin-og.jpg');
@endphp

@section('seo-title', $seoTitle)
@section('seo-description', $seoDescription)
@section('seo-keywords', $seoKeywords)
@section('og-image', $ogImage)
@section('og-type', 'product')
```

## 4. その他の主要画面設計

### 4.1 トップページ（home.blade.php）

```blade
@extends('layouts.app')

@section('content')
<!-- ヒーローセクション -->
<section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-6">
            古銭の価値を、正確に。
        </h1>
        <p class="text-xl md:text-2xl mb-8 text-blue-100">
            地金相場と市場データで構造化した古銭価値データベース
        </p>
        <div class="flex flex-col sm:flex-row justify-center gap-4">
            <a href="{{ route('coins.index') }}" 
               class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-blue-50 transition-colors">
                古銭を検索する
            </a>
            <a href="{{ route('buyers.index') }}" 
               class="border border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                買取業者を探す
            </a>
        </div>
    </div>
</section>

<!-- 特徴セクション -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">こせんばの特徴</h2>
            <p class="text-lg text-gray-600">正確な価値判定で、あなたの古銭の真の価値を知る</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- 地金換算 -->
            <div class="text-center">
                <div class="bg-yellow-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-yellow-600" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">正確な地金換算</h3>
                <p class="text-gray-600">最新の金銀相場に基づく理論価格を自動計算</p>
            </div>
            <!-- 市場価格 -->
            <div class="text-center">
                <div class="bg-blue-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        <path fill-rule="evenodd" d="M14.447 6.106a1 1 0 00-1.341-.447L9.553 7.106A1 1 0 009 8v1.553a1 1 0 00.553.894l3.553 1.447a1 1 0 001.341-.447A9.952 9.952 0 0016 7a9.952 9.952 0 00-1.553-3.894z" clip-rule="evenodd"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">市場価格トレンド</h3>
                <p class="text-gray-600">実際の取引データに基づく価格推移を表示</p>
            </div>
            <!-- 買取業者 -->
            <div class="text-center">
                <div class="bg-green-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3z"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">信頼できる買取業者</h3>
                <p class="text-gray-600">古銭種別に特化した優良業者をご紹介</p>
            </div>
        </div>
    </div>
</section>

<!-- 人気古銭セクション -->
<section class="py-16 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900">人気の古銭</h2>
            <a href="{{ route('coins.index') }}" class="text-blue-600 hover:text-blue-700">すべて見る →</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($popularCoins as $coin)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
                <a href="{{ route('coins.show', $coin) }}">
                    <div class="aspect-square bg-gray-100">
                        @if($coin->main_image_url)
                            <img src="{{ $coin->main_image_url }}" 
                                 alt="{{ $coin->name }}" 
                                 class="w-full h-full object-cover"
                                 loading="lazy">
                        @endif
                    </div>
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900 mb-1 truncate">{{ $coin->name }}</h3>
                        <p class="text-sm text-gray-600 mb-2">{{ $coin->category->name }}</p>
                        <div class="flex justify-between items-center">
                            <span class="text-xs px-2 py-1 rounded {{ 
                                $coin->rarity_score >= 7 ? 'bg-purple-100 text-purple-800' : 
                                ($coin->rarity_score >= 5 ? 'bg-yellow-100 text-yellow-800' : 
                                 'bg-green-100 text-green-800') 
                            }}">
                                {{ $coin->rarity_rank }}
                            </span>
                            <span class="text-xs text-gray-500">{{ number_format($coin->view_count) }} views</span>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>

<!-- CTAセクション -->
<section class="py-16 bg-blue-600">
    <div class="max-w-4xl mx-auto text-center px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-white mb-4">
            古銭の価値を調べてみませんか？
        </h2>
        <p class="text-xl text-blue-100 mb-8">
            無料で古銭の価格情報と買取業者をチェック
        </p>
        <a href="{{ route('coins.index') }}" 
           class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-blue-50 transition-colors">
            今すぐ検索する
        </a>
    </div>
</section>
@endsection
```

### 4.2 古銭一覧ページ（coins/index.blade.php）

```blade
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col lg:flex-row gap-8">
        
        <!-- フィルターサイドバー -->
        <div class="lg:w-64 flex-shrink-0">
            <form method="GET" class="space-y-6">
                <!-- カテゴリフィルター -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">カテゴリ</label>
                    <select name="category" class="w-full border-gray-300 rounded-md">
                        <option value="">すべてのカテゴリ</option>
                        @foreach($categories as $category)
                        <option value="{{ $category->id }}" 
                                {{ request('category') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                
                <!-- 希少度フィルター -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">希少度</label>
                    <select name="rarity" class="w-full border-gray-300 rounded-md">
                        <option value="">すべて</option>
                        <option value="1-3" {{ request('rarity') === '1-3' ? 'selected' : '' }}>一般的（1-3）</option>
                        <option value="4-6" {{ request('rarity') === '4-6' ? 'selected' : '' }}>やや希少（4-6）</option>
                        <option value="7-8" {{ request('rarity') === '7-8' ? 'selected' : '' }}>希少（7-8）</option>
                        <option value="9-10" {{ request('rarity') === '9-10' ? 'selected' : '' }}>超希少（9-10）</option>
                    </select>
                </div>
                
                <!-- 年代フィルター -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">発行年</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="year_start" placeholder="開始年" 
                               value="{{ request('year_start') }}" 
                               class="border-gray-300 rounded-md text-sm">
                        <input type="number" name="year_end" placeholder="終了年" 
                               value="{{ request('year_end') }}" 
                               class="border-gray-300 rounded-md text-sm">
                    </div>
                </div>
                
                <button type="submit" 
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                    検索
                </button>
                
                @if(request()->hasAny(['category', 'search', 'rarity', 'year_start', 'year_end']))
                <a href="{{ route('coins.index') }}" 
                   class="block w-full text-center border border-gray-300 py-2 px-4 rounded-lg hover:bg-gray-50 transition-colors">
                    条件をリセット
                </a>
                @endif
            </form>
        </div>
        
        <!-- メインコンテンツ -->
        <div class="flex-1">
            <!-- 結果サマリー -->
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">古銭データベース</h1>
                <p class="text-gray-600">
                    {{ number_format($coins->total()) }}件の古銭が見つかりました
                    @if(request()->hasAny(['category', 'search', 'rarity', 'year_start', 'year_end']))
                        （検索条件: 
                        @if(request('search'))
                            「{{ request('search') }}」
                        @endif
                        @if(request('category'))
                            {{ $categories->find(request('category'))->name ?? '' }}
                        @endif
                        ）
                    @endif
                </p>
            </div>
            
            <!-- 古銭一覧グリッド -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-8">
                @forelse($coins as $coin)
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
                    <a href="{{ route('coins.show', $coin) }}">
                        <div class="aspect-square bg-gray-100">
                            @if($coin->main_image_url)
                                <img src="{{ $coin->main_image_url }}" 
                                     alt="{{ $coin->name }}" 
                                     class="w-full h-full object-cover"
                                     loading="lazy">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-gray-400">
                                    <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="font-semibold text-gray-900 mb-1 text-sm">{{ $coin->name }}</h3>
                            <p class="text-xs text-gray-600 mb-2">{{ $coin->category->name }}</p>
                            @if($coin->year_range)
                            <p class="text-xs text-gray-500 mb-2">{{ $coin->year_range }}</p>
                            @endif
                            <div class="flex justify-between items-center">
                                <span class="text-xs px-2 py-1 rounded {{ 
                                    $coin->rarity_score >= 7 ? 'bg-purple-100 text-purple-800' : 
                                    ($coin->rarity_score >= 5 ? 'bg-yellow-100 text-yellow-800' : 
                                     'bg-green-100 text-green-800') 
                                }}">
                                    {{ $coin->rarity_rank }}
                                </span>
                                @if($coin->view_count > 0)
                                <span class="text-xs text-gray-500">{{ number_format($coin->view_count) }} views</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
                @empty
                <div class="col-span-full text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">古銭が見つかりません</h3>
                    <p class="mt-1 text-sm text-gray-500">検索条件を変更して再度お試しください</p>
                </div>
                @endforelse
            </div>
            
            <!-- ページネーション -->
            @if($coins->hasPages())
            <div class="flex justify-center">
                {{ $coins->withQueryString()->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
```

## 5. JavaScript/Alpine.js設計

### 5.1 検索サジェスト機能

```javascript
// resources/js/components/search-suggest.js
function searchSuggest() {
    return {
        query: '',
        suggestions: [],
        loading: false,
        
        getSuggestions() {
            if (this.query.length < 2) {
                this.suggestions = [];
                return;
            }
            
            this.loading = true;
            fetch(`/api/suggest/coins?q=${encodeURIComponent(this.query)}`)
                .then(response => response.json())
                .then(data => {
                    this.suggestions = data;
                    this.loading = false;
                })
                .catch(error => {
                    console.error('Search error:', error);
                    this.loading = false;
                });
        }
    }
}

// グローバル登録
window.searchSuggest = searchSuggest;
```

### 5.2 価格チャート表示

```javascript
// resources/js/components/price-chart.js
function priceChart(coinSlug) {
    return {
        chartData: null,
        loading: true,
        
        async init() {
            try {
                const response = await fetch(`/api/coins/${coinSlug}/price-history?days=30`);
                const data = await response.json();
                this.chartData = data;
                this.loading = false;
                this.renderChart();
            } catch (error) {
                console.error('Chart error:', error);
                this.loading = false;
            }
        },
        
        renderChart() {
            // Chart.jsまたはApex Chartsを使用してチャート描画
            // 実装詳細は省略
        }
    }
}

window.priceChart = priceChart;
```

このBlade画面設計により、SEO最適化されたモバイルファーストなインターフェースを実現し、特に古銭詳細ページでは豊富な情報を整理して表示できます。