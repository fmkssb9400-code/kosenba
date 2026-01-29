# こせんば Filament管理画面設計書

## 1. 管理画面全体設計

### 1.1 基本設定

```php
// config/filament.php
return [
    'path' => 'admin',
    'domain' => null,
    'brand' => 'こせんば 管理システム',
    'auth' => [
        'guard' => 'web',
        'pages' => [
            'login' => \App\Filament\Pages\Auth\Login::class,
        ],
    ],
    'pages' => [
        'namespace' => 'App\\Filament\\Pages',
        'path' => app_path('Filament/Pages'),
    ],
    'resources' => [
        'namespace' => 'App\\Filament\\Resources',
        'path' => app_path('Filament/Resources'),
    ],
    'widgets' => [
        'namespace' => 'App\\Filament\\Widgets',
        'path' => app_path('Filament/Widgets'),
    ],
    'navigation' => [
        'groups' => [
            'データベース管理' => [
                'icon' => 'heroicon-o-database',
                'collapsible' => true,
            ],
            'コンテンツ管理' => [
                'icon' => 'heroicon-o-document-text',
                'collapsible' => true,
            ],
            'システム管理' => [
                'icon' => 'heroicon-o-cog',
                'collapsible' => true,
            ],
        ],
    ],
];
```

### 1.2 ダッシュボード設計

```php
// app/Filament/Pages/Dashboard.php
<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static string $view = 'filament.pages.dashboard';

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\StatsOverview::class,
            \App\Filament\Widgets\CoinActivityChart::class,
            \App\Filament\Widgets\RecentActivityWidget::class,
        ];
    }
}
```

## 2. Resource設計

### 2.1 CoinResource（古銭管理）

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CoinResource\Pages;
use App\Filament\Resources\CoinResource\RelationManagers;
use App\Models\Coin;
use App\Models\Category;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

class CoinResource extends Resource
{
    protected static ?string $model = Coin::class;
    protected static ?string $navigationIcon = 'heroicon-o-currency-yen';
    protected static ?string $navigationLabel = '古銭管理';
    protected static ?string $navigationGroup = 'データベース管理';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('古銭名')
                                    ->required()
                                    ->maxLength(200)
                                    ->reactive()
                                    ->afterStateUpdated(function (Closure $set, $state) {
                                        $set('slug', \Str::slug($state));
                                    }),

                                Forms\Components\TextInput::make('slug')
                                    ->label('スラッグ')
                                    ->required()
                                    ->maxLength(200)
                                    ->unique(Coin::class, 'slug', ignoreRecord: true)
                                    ->rules(['alpha_dash'])
                                    ->helperText('URL用の一意識別子（英数字とハイフンのみ）'),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('category_id')
                                    ->label('カテゴリ')
                                    ->required()
                                    ->options(Category::active()->pluck('name', 'id'))
                                    ->searchable(),

                                Forms\Components\TextInput::make('denomination')
                                    ->label('額面')
                                    ->maxLength(50),
                            ]),

                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('year_start')
                                    ->label('発行開始年')
                                    ->numeric()
                                    ->minValue(1600)
                                    ->maxValue(date('Y')),

                                Forms\Components\TextInput::make('year_end')
                                    ->label('発行終了年')
                                    ->numeric()
                                    ->minValue(1600)
                                    ->maxValue(date('Y')),

                                Forms\Components\TextInput::make('era')
                                    ->label('時代')
                                    ->maxLength(50)
                                    ->placeholder('明治、大正、昭和等'),
                            ]),

                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('weight_grams')
                                    ->label('重量（グラム）')
                                    ->numeric()
                                    ->step(0.001)
                                    ->minValue(0),

                                Forms\Components\TextInput::make('diameter_mm')
                                    ->label('直径（mm）')
                                    ->numeric()
                                    ->step(0.01)
                                    ->minValue(0),

                                Forms\Components\TextInput::make('thickness_mm')
                                    ->label('厚さ（mm）')
                                    ->numeric()
                                    ->step(0.01)
                                    ->minValue(0),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('material')
                                    ->label('材質')
                                    ->maxLength(100),

                                Forms\Components\TextInput::make('mintage')
                                    ->label('発行枚数')
                                    ->numeric()
                                    ->minValue(0),
                            ]),

                        Forms\Components\Select::make('rarity_score')
                            ->label('希少度スコア')
                            ->required()
                            ->options([
                                1 => '1 - 非常に一般的',
                                2 => '2 - 一般的',
                                3 => '3 - やや一般的',
                                4 => '4 - 普通',
                                5 => '5 - やや希少',
                                6 => '6 - 希少',
                                7 => '7 - とても希少',
                                8 => '8 - 非常に希少',
                                9 => '9 - 極めて希少',
                                10 => '10 - 伝説級',
                            ]),

                        Forms\Components\FileUpload::make('main_image_url')
                            ->label('メイン画像')
                            ->image()
                            ->directory('coins')
                            ->visibility('public')
                            ->imageCropAspectRatio('1:1')
                            ->imageResizeTargetWidth(800)
                            ->imageResizeTargetHeight(800),

                        Forms\Components\Textarea::make('description')
                            ->label('詳細説明')
                            ->rows(4)
                            ->maxLength(65535),

                        Forms\Components\Textarea::make('historical_note')
                            ->label('歴史的背景')
                            ->rows(3)
                            ->maxLength(65535),

                        Forms\Components\Textarea::make('identification_tips')
                            ->label('識別ポイント')
                            ->rows(3)
                            ->maxLength(65535),

                        Forms\Components\Toggle::make('is_active')
                            ->label('有効')
                            ->default(true),
                    ]),

                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Section::make('SEO設定')
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')
                                    ->label('SEOタイトル')
                                    ->maxLength(200)
                                    ->helperText('空白の場合は古銭名が使用されます'),

                                Forms\Components\Textarea::make('seo_description')
                                    ->label('SEO説明文')
                                    ->maxLength(300)
                                    ->rows(2)
                                    ->helperText('検索結果に表示される説明文'),

                                Forms\Components\TagsInput::make('seo_keywords')
                                    ->label('SEOキーワード')
                                    ->separator(',')
                                    ->helperText('カンマ区切りでキーワードを入力'),
                            ])
                            ->collapsible()
                            ->collapsed(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('main_image_url')
                    ->label('画像')
                    ->square()
                    ->size(60)
                    ->defaultImageUrl(url('/images/default-coin.png')),

                Tables\Columns\TextColumn::make('name')
                    ->label('古銭名')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('カテゴリ')
                    ->sortable(),

                Tables\Columns\TextColumn::make('year_range')
                    ->label('発行年')
                    ->sortable(['year_start', 'year_end']),

                Tables\Columns\BadgeColumn::make('rarity_score')
                    ->label('希少度')
                    ->enum([
                        1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5',
                        6 => '6', 7 => '7', 8 => '8', 9 => '9', 10 => '10',
                    ])
                    ->colors([
                        'success' => [1, 2, 3],
                        'warning' => [4, 5, 6],
                        'danger' => [7, 8, 9, 10],
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('view_count')
                    ->label('閲覧数')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('有効')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('更新日')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->label('カテゴリ'),

                Tables\Filters\SelectFilter::make('rarity_score')
                    ->label('希少度')
                    ->options([
                        '1-3' => '一般的 (1-3)',
                        '4-6' => 'やや希少 (4-6)',
                        '7-8' => '希少 (7-8)',
                        '9-10' => '超希少 (9-10)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['value'], function ($query, $value) {
                            [$min, $max] = explode('-', $value);
                            return $query->whereBetween('rarity_score', [$min, $max]);
                        });
                    }),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('有効/無効'),

                Tables\Filters\Filter::make('created_from')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('作成日（開始）'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['created_from'],
                            fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                        );
                    }),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('view_front')
                        ->label('サイトで確認')
                        ->url(fn (Coin $record): string => route('coins.show', $record))
                        ->openUrlInNewTab()
                        ->icon('heroicon-o-external-link'),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
                Tables\Actions\BulkAction::make('toggle_active')
                    ->label('有効/無効切り替え')
                    ->action(function (Collection $records) {
                        $records->each(function ($record) {
                            $record->update(['is_active' => !$record->is_active]);
                        });
                    })
                    ->requiresConfirmation()
                    ->icon('heroicon-o-switch-horizontal'),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\CoinMetalsRelationManager::class,
            RelationManagers\MarketPriceRecordsRelationManager::class,
            RelationManagers\MeltValuesRelationManager::class,
            RelationManagers\BuyersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoins::route('/'),
            'create' => Pages\CreateCoin::route('/create'),
            'edit' => Pages\EditCoin::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['category']);
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'カテゴリ' => $record->category->name,
            '発行年' => $record->year_range,
            '希少度' => $record->rarity_score . '/10',
        ];
    }
}
```

### 2.2 CategoryResource（カテゴリ管理）

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static ?string $navigationIcon = 'heroicon-o-folder';
    protected static ?string $navigationLabel = 'カテゴリ管理';
    protected static ?string $navigationGroup = 'データベース管理';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('カテゴリ名')
                                    ->required()
                                    ->maxLength(100)
                                    ->reactive()
                                    ->afterStateUpdated(function (Closure $set, $state) {
                                        $set('slug', \Str::slug($state));
                                    }),

                                Forms\Components\TextInput::make('slug')
                                    ->label('スラッグ')
                                    ->required()
                                    ->maxLength(100)
                                    ->unique(Category::class, 'slug', ignoreRecord: true)
                                    ->rules(['alpha_dash']),
                            ]),

                        Forms\Components\Textarea::make('description')
                            ->label('カテゴリ説明')
                            ->rows(3),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('sort_order')
                                    ->label('表示順')
                                    ->numeric()
                                    ->default(0)
                                    ->helperText('数値が小さいほど上位に表示'),

                                Forms\Components\Toggle::make('is_active')
                                    ->label('有効')
                                    ->default(true),
                            ]),

                        Forms\Components\Section::make('SEO設定')
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')
                                    ->label('SEOタイトル')
                                    ->maxLength(200),

                                Forms\Components\Textarea::make('seo_description')
                                    ->label('SEO説明文')
                                    ->maxLength(300)
                                    ->rows(2),
                            ])
                            ->collapsible()
                            ->collapsed(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('カテゴリ名')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('coins_count')
                    ->label('古銭数')
                    ->counts('coins')
                    ->sortable(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('表示順')
                    ->sortable(),

                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('有効')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('更新日')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('有効/無効'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('view_front')
                        ->label('サイトで確認')
                        ->url(fn (Category $record): string => route('categories.show', $record))
                        ->openUrlInNewTab()
                        ->icon('heroicon-o-external-link'),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
```

### 2.3 BuyerResource（買取業者管理）

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BuyerResource\Pages;
use App\Filament\Resources\BuyerResource\RelationManagers;
use App\Models\Buyer;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;

class BuyerResource extends Resource
{
    protected static ?string $model = Buyer::class;
    protected static ?string $navigationIcon = 'heroicon-o-office-building';
    protected static ?string $navigationLabel = '買取業者管理';
    protected static ?string $navigationGroup = 'データベース管理';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('業者名')
                                    ->required()
                                    ->maxLength(200)
                                    ->reactive()
                                    ->afterStateUpdated(function (Closure $set, $state) {
                                        $set('slug', \Str::slug($state));
                                    }),

                                Forms\Components\TextInput::make('slug')
                                    ->label('スラッグ')
                                    ->required()
                                    ->maxLength(200)
                                    ->unique(Buyer::class, 'slug', ignoreRecord: true)
                                    ->rules(['alpha_dash']),
                            ]),

                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Select::make('company_type')
                                    ->label('業者種別')
                                    ->required()
                                    ->options([
                                        'individual' => '個人事業',
                                        'company' => '企業',
                                        'chain' => 'チェーン店',
                                    ]),

                                Forms\Components\TextInput::make('established_year')
                                    ->label('設立年')
                                    ->numeric()
                                    ->minValue(1900)
                                    ->maxValue(date('Y')),

                                Forms\Components\TextInput::make('license_number')
                                    ->label('許可番号')
                                    ->maxLength(100),
                            ]),

                        Forms\Components\Textarea::make('description')
                            ->label('業者説明')
                            ->rows(3),

                        Forms\Components\Textarea::make('strengths')
                            ->label('強み・特徴')
                            ->rows(3),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('website_url')
                                    ->label('公式サイトURL')
                                    ->url()
                                    ->maxLength(500),

                                Forms\Components\TextInput::make('business_hours')
                                    ->label('営業時間')
                                    ->maxLength(200)
                                    ->placeholder('平日9:00-18:00'),
                            ]),

                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('rating_score')
                                    ->label('評価スコア')
                                    ->numeric()
                                    ->step(0.1)
                                    ->minValue(0)
                                    ->maxValue(5.0)
                                    ->suffix('/ 5.0'),

                                Forms\Components\TextInput::make('review_count')
                                    ->label('レビュー数')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0),

                                Forms\Components\Toggle::make('is_featured')
                                    ->label('注目業者')
                                    ->helperText('トップページに表示されます'),
                            ]),

                        Forms\Components\Toggle::make('is_active')
                            ->label('有効')
                            ->default(true),
                    ]),

                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Section::make('SEO設定')
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')
                                    ->label('SEOタイトル')
                                    ->maxLength(200),

                                Forms\Components\Textarea::make('seo_description')
                                    ->label('SEO説明文')
                                    ->maxLength(300)
                                    ->rows(2),
                            ])
                            ->collapsible()
                            ->collapsed(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('業者名')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                Tables\Columns\BadgeColumn::make('company_type')
                    ->label('種別')
                    ->enum([
                        'individual' => '個人',
                        'company' => '企業',
                        'chain' => 'チェーン',
                    ])
                    ->colors([
                        'primary' => 'individual',
                        'success' => 'company',
                        'warning' => 'chain',
                    ]),

                Tables\Columns\TextColumn::make('rating_score')
                    ->label('評価')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 1) . ' / 5.0' : '-'),

                Tables\Columns\TextColumn::make('review_count')
                    ->label('レビュー数')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\BooleanColumn::make('is_featured')
                    ->label('注目'),

                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('有効')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('更新日')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('company_type')
                    ->label('業者種別')
                    ->options([
                        'individual' => '個人事業',
                        'company' => '企業',
                        'chain' => 'チェーン店',
                    ]),

                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('注目業者'),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('有効/無効'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('view_front')
                        ->label('サイトで確認')
                        ->url(fn (Buyer $record): string => route('buyers.show', $record))
                        ->openUrlInNewTab()
                        ->icon('heroicon-o-external-link'),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ContactsRelationManager::class,
            RelationManagers\CoinsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBuyers::route('/'),
            'create' => Pages\CreateBuyer::route('/create'),
            'edit' => Pages\EditBuyer::route('/{record}/edit'),
        ];
    }
}
```

### 2.4 MarketPriceRecordResource（価格記録管理）

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MarketPriceRecordResource\Pages;
use App\Models\MarketPriceRecord;
use App\Models\Coin;
use App\Models\Condition;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;

class MarketPriceRecordResource extends Resource
{
    protected static ?string $model = MarketPriceRecord::class;
    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationLabel = '価格記録管理';
    protected static ?string $navigationGroup = 'データベース管理';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('coin_id')
                                    ->label('古銭')
                                    ->required()
                                    ->searchable()
                                    ->getSearchResultsUsing(function (string $search) {
                                        return Coin::where('name', 'like', "%{$search}%")
                                            ->limit(50)
                                            ->pluck('name', 'id');
                                    })
                                    ->getOptionLabelUsing(fn ($value): ?string => 
                                        Coin::find($value)?->name),

                                Forms\Components\Select::make('condition_id')
                                    ->label('保存状態')
                                    ->required()
                                    ->options(Condition::active()->pluck('name', 'id')),
                            ]),

                        Forms\Components\DatePicker::make('record_date')
                            ->label('記録日')
                            ->required()
                            ->default(now())
                            ->maxDate(now()),

                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('price_min')
                                    ->label('最低価格（円）')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(1),

                                Forms\Components\TextInput::make('price_max')
                                    ->label('最高価格（円）')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(1),

                                Forms\Components\TextInput::make('price_average')
                                    ->label('平均価格（円）')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(1),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('sample_count')
                                    ->label('サンプル数')
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),

                                Forms\Components\TextInput::make('data_source')
                                    ->label('データソース')
                                    ->maxLength(200)
                                    ->placeholder('オークション、業者サイト等'),
                            ]),

                        Forms\Components\Textarea::make('note')
                            ->label('備考')
                            ->rows(3),

                        Forms\Components\Toggle::make('is_verified')
                            ->label('検証済み')
                            ->default(false)
                            ->helperText('価格データの信頼性が確認された場合にチェック'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('coin.name')
                    ->label('古銭名')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('condition.name')
                    ->label('保存状態')
                    ->sortable(),

                Tables\Columns\TextColumn::make('record_date')
                    ->label('記録日')
                    ->date('Y/m/d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('price_range')
                    ->label('価格レンジ'),

                Tables\Columns\TextColumn::make('sample_count')
                    ->label('サンプル数')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('reliability_rank')
                    ->label('信頼度')
                    ->enum([
                        '高' => '高',
                        '中' => '中',
                        '低' => '低',
                        '不明' => '不明',
                    ])
                    ->colors([
                        'success' => '高',
                        'warning' => '中',
                        'danger' => '低',
                        'secondary' => '不明',
                    ]),

                Tables\Columns\BooleanColumn::make('is_verified')
                    ->label('検証済み')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('更新日')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('coin')
                    ->relationship('coin', 'name')
                    ->searchable()
                    ->multiple(),

                Tables\Filters\SelectFilter::make('condition')
                    ->relationship('condition', 'name'),

                Tables\Filters\TernaryFilter::make('is_verified')
                    ->label('検証済み'),

                Tables\Filters\Filter::make('record_date')
                    ->form([
                        Forms\Components\DatePicker::make('date_from')
                            ->label('記録日（開始）'),
                        Forms\Components\DatePicker::make('date_until')
                            ->label('記録日（終了）'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('record_date', '>=', $date),
                            )
                            ->when(
                                $data['date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('record_date', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
                Tables\Actions\BulkAction::make('mark_verified')
                    ->label('検証済みに変更')
                    ->action(function (Collection $records) {
                        $records->each->update(['is_verified' => true]);
                    })
                    ->requiresConfirmation()
                    ->icon('heroicon-o-check-circle'),
            ])
            ->defaultSort('record_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMarketPriceRecords::route('/'),
            'create' => Pages\CreateMarketPriceRecord::route('/create'),
            'edit' => Pages\EditMarketPriceRecord::route('/{record}/edit'),
        ];
    }
}
```

### 2.5 ArticleResource（記事管理）

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArticleResource\Pages;
use App\Models\Article;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = '記事管理';
    protected static ?string $navigationGroup = 'コンテンツ管理';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('記事タイトル')
                                    ->required()
                                    ->maxLength(300)
                                    ->reactive()
                                    ->afterStateUpdated(function (Closure $set, $state) {
                                        $set('slug', \Str::slug($state));
                                    }),

                                Forms\Components\TextInput::make('slug')
                                    ->label('スラッグ')
                                    ->required()
                                    ->maxLength(300)
                                    ->unique(Article::class, 'slug', ignoreRecord: true)
                                    ->rules(['alpha_dash']),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Select::make('category')
                                    ->label('記事カテゴリ')
                                    ->required()
                                    ->options([
                                        'basic' => '古銭基礎知識',
                                        'history' => '古銭の歴史',
                                        'guide' => '買取ガイド',
                                        'market' => '相場情報',
                                        'identification' => '鑑定・識別',
                                        'news' => 'ニュース',
                                    ]),

                                Forms\Components\TextInput::make('author')
                                    ->label('著者')
                                    ->maxLength(100)
                                    ->default(auth()->user()?->name),
                            ]),

                        Forms\Components\Textarea::make('excerpt')
                            ->label('記事要約')
                            ->rows(3)
                            ->maxLength(500)
                            ->helperText('記事一覧に表示される要約文'),

                        Forms\Components\FileUpload::make('featured_image_url')
                            ->label('アイキャッチ画像')
                            ->image()
                            ->directory('articles')
                            ->visibility('public')
                            ->imageCropAspectRatio('16:9')
                            ->imageResizeTargetWidth(1200)
                            ->imageResizeTargetHeight(675),

                        Forms\Components\MarkdownEditor::make('content')
                            ->label('記事本文')
                            ->required()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('articles/attachments'),

                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('ステータス')
                                    ->required()
                                    ->options([
                                        'draft' => '下書き',
                                        'published' => '公開',
                                        'archived' => 'アーカイブ',
                                    ])
                                    ->default('draft'),

                                Forms\Components\DateTimePicker::make('published_at')
                                    ->label('公開日時')
                                    ->withoutSeconds()
                                    ->default(now()),

                                Forms\Components\Toggle::make('is_featured')
                                    ->label('注目記事')
                                    ->helperText('トップページに表示されます'),
                            ]),
                    ]),

                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Section::make('SEO設定')
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')
                                    ->label('SEOタイトル')
                                    ->maxLength(200)
                                    ->helperText('空白の場合は記事タイトルが使用されます'),

                                Forms\Components\Textarea::make('seo_description')
                                    ->label('SEO説明文')
                                    ->maxLength(300)
                                    ->rows(2)
                                    ->helperText('検索結果に表示される説明文'),

                                Forms\Components\TagsInput::make('seo_keywords')
                                    ->label('SEOキーワード')
                                    ->separator(',')
                                    ->helperText('カンマ区切りでキーワードを入力'),
                            ])
                            ->collapsible()
                            ->collapsed(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('featured_image_url')
                    ->label('画像')
                    ->square()
                    ->size(60),

                Tables\Columns\TextColumn::make('title')
                    ->label('記事タイトル')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                Tables\Columns\BadgeColumn::make('category')
                    ->label('カテゴリ')
                    ->enum([
                        'basic' => '基礎',
                        'history' => '歴史',
                        'guide' => 'ガイド',
                        'market' => '相場',
                        'identification' => '鑑定',
                        'news' => 'ニュース',
                    ])
                    ->colors([
                        'primary' => 'basic',
                        'success' => 'history',
                        'warning' => 'guide',
                        'info' => 'market',
                        'danger' => 'identification',
                        'secondary' => 'news',
                    ]),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('ステータス')
                    ->enum([
                        'draft' => '下書き',
                        'published' => '公開',
                        'archived' => 'アーカイブ',
                    ])
                    ->colors([
                        'warning' => 'draft',
                        'success' => 'published',
                        'secondary' => 'archived',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('view_count')
                    ->label('閲覧数')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state)),

                Tables\Columns\BooleanColumn::make('is_featured')
                    ->label('注目'),

                Tables\Columns\TextColumn::make('published_at')
                    ->label('公開日')
                    ->date('Y/m/d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('更新日')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('カテゴリ')
                    ->options([
                        'basic' => '古銭基礎知識',
                        'history' => '古銭の歴史',
                        'guide' => '買取ガイド',
                        'market' => '相場情報',
                        'identification' => '鑑定・識別',
                        'news' => 'ニュース',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('ステータス')
                    ->options([
                        'draft' => '下書き',
                        'published' => '公開',
                        'archived' => 'アーカイブ',
                    ]),

                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('注目記事'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('view_front')
                        ->label('サイトで確認')
                        ->url(fn (Article $record): string => route('articles.show', $record))
                        ->openUrlInNewTab()
                        ->visible(fn (Article $record): bool => $record->status === 'published')
                        ->icon('heroicon-o-external-link'),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
                Tables\Actions\BulkAction::make('publish')
                    ->label('公開')
                    ->action(function (Collection $records) {
                        $records->each(function ($record) {
                            $record->update([
                                'status' => 'published',
                                'published_at' => $record->published_at ?? now(),
                            ]);
                        });
                    })
                    ->requiresConfirmation()
                    ->icon('heroicon-o-eye'),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit' => Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}
```

## 3. Dashboard Widgets（ダッシュボードウィジェット）

### 3.1 統計概要ウィジェット

```php
<?php

namespace App\Filament\Widgets;

use App\Models\Coin;
use App\Models\Article;
use App\Models\Buyer;
use App\Models\MarketPriceRecord;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;

class StatsOverview extends BaseWidget
{
    protected function getCards(): array
    {
        return [
            Card::make('古銭総数', Coin::count())
                ->description('アクティブ: ' . Coin::where('is_active', true)->count())
                ->descriptionIcon('heroicon-o-currency-yen')
                ->color('success'),

            Card::make('買取業者数', Buyer::count())
                ->description('アクティブ: ' . Buyer::where('is_active', true)->count())
                ->descriptionIcon('heroicon-o-office-building')
                ->color('warning'),

            Card::make('価格記録数', MarketPriceRecord::count())
                ->description('今月追加: ' . MarketPriceRecord::whereMonth('created_at', now()->month)->count())
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->color('primary'),

            Card::make('公開記事数', Article::where('status', 'published')->count())
                ->description('下書き: ' . Article::where('status', 'draft')->count())
                ->descriptionIcon('heroicon-o-document-text')
                ->color('info'),
        ];
    }
}
```

### 3.2 古銭活動チャート

```php
<?php

namespace App\Filament\Widgets;

use App\Models\Coin;
use Filament\Widgets\LineChartWidget;
use Illuminate\Support\Carbon;

class CoinActivityChart extends BaseWidget
{
    protected static ?string $heading = '古銭閲覧数推移（30日間）';

    protected function getData(): array
    {
        $data = collect();
        $labels = collect();

        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels->push($date->format('m/d'));
            
            // 実際にはview_logテーブルなどから日別閲覧数を取得
            // ここでは仮のデータ
            $data->push(rand(100, 1000));
        }

        return [
            'datasets' => [
                [
                    'label' => '閲覧数',
                    'data' => $data->toArray(),
                    'borderColor' => 'rgb(59, 130, 246)',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                ],
            ],
            'labels' => $labels->toArray(),
        ];
    }
}
```

### 3.3 最近の活動ウィジェット

```php
<?php

namespace App\Filament\Widgets;

use App\Models\Coin;
use App\Models\Article;
use App\Models\MarketPriceRecord;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentActivityWidget extends BaseWidget
{
    protected static ?string $heading = '最近の活動';
    
    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return collect([
            ...Coin::latest()->limit(5)->get()->map(function ($coin) {
                return (object) [
                    'type' => '古銭',
                    'name' => $coin->name,
                    'action' => '更新',
                    'date' => $coin->updated_at,
                    'url' => '/admin/coins/' . $coin->id . '/edit',
                ];
            }),
            ...Article::latest()->limit(5)->get()->map(function ($article) {
                return (object) [
                    'type' => '記事',
                    'name' => $article->title,
                    'action' => $article->status === 'published' ? '公開' : '更新',
                    'date' => $article->updated_at,
                    'url' => '/admin/articles/' . $article->id . '/edit',
                ];
            }),
            ...MarketPriceRecord::latest()->limit(5)->get()->map(function ($record) {
                return (object) [
                    'type' => '価格記録',
                    'name' => $record->coin->name . ' - ' . $record->condition->name,
                    'action' => '追加',
                    'date' => $record->created_at,
                    'url' => '/admin/market-price-records/' . $record->id . '/edit',
                ];
            }),
        ])
        ->sortByDesc('date')
        ->take(10);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\BadgeColumn::make('type')
                ->label('種別')
                ->colors([
                    'primary' => '古銭',
                    'success' => '記事', 
                    'warning' => '価格記録',
                ]),
                
            Tables\Columns\TextColumn::make('name')
                ->label('名前')
                ->limit(40),
                
            Tables\Columns\TextColumn::make('action')
                ->label('操作'),
                
            Tables\Columns\TextColumn::make('date')
                ->label('日時')
                ->dateTime('m/d H:i'),
        ];
    }
}
```

このFilament管理画面設計により、効率的で使いやすい管理インターフェースを構築できます。各Resourceは適切にバリデーション、検索、フィルタリング機能を備え、データの一括操作も可能になっています。