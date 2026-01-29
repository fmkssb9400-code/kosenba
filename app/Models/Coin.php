<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coin extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'year_start',
        'year_end',
        'denomination',
        'era',
        'material',
        'weight_grams',
        'diameter_mm',
        'thickness_mm',
        'mintage',
        'rarity_score',
        'description',
        'historical_note',
        'identification_tips',
        'main_image_url',
        'is_active',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'view_count',
    ];

    protected $casts = [
        'year_start' => 'integer',
        'year_end' => 'integer',
        'weight_grams' => 'decimal:3',
        'diameter_mm' => 'decimal:2',
        'thickness_mm' => 'decimal:2',
        'mintage' => 'integer',
        'rarity_score' => 'integer',
        'is_active' => 'boolean',
        'view_count' => 'integer',
    ];

    /**
     * カテゴリとのリレーション
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * 地金情報とのリレーション
     */
    public function coinMetals(): HasMany
    {
        return $this->hasMany(CoinMetal::class);
    }

    /**
     * アクティブな地金情報のみ
     */
    public function activeCoinMetals(): HasMany
    {
        return $this->coinMetals()->where('is_active', true);
    }

    /**
     * 地金換算値とのリレーション
     */
    public function meltValues(): HasMany
    {
        return $this->hasMany(MeltValue::class);
    }

    /**
     * 市場価格記録とのリレーション
     */
    public function marketPriceRecords(): HasMany
    {
        return $this->hasMany(MarketPriceRecord::class);
    }

    /**
     * 買取業者との多対多リレーション
     */
    public function buyers(): BelongsToMany
    {
        return $this->belongsToMany(Buyer::class, 'coin_buyer_strengths')
            ->withPivot(['strength_level', 'specialization_note', 'last_updated', 'is_active'])
            ->withTimestamps();
    }

    /**
     * 得意な買取業者（Expert/High レベルのみ）
     */
    public function expertBuyers(): BelongsToMany
    {
        return $this->buyers()->wherePivotIn('strength_level', ['expert', 'high']);
    }

    /**
     * アクティブな古銭のスコープ
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * カテゴリでフィルタ
     */
    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * 希少度でフィルタ
     */
    public function scopeByRarity($query, $minRarity = null, $maxRarity = null)
    {
        if ($minRarity) {
            $query->where('rarity_score', '>=', $minRarity);
        }
        if ($maxRarity) {
            $query->where('rarity_score', '<=', $maxRarity);
        }
        return $query;
    }

    /**
     * 年代でフィルタ
     */
    public function scopeByYear($query, $startYear = null, $endYear = null)
    {
        if ($startYear) {
            $query->where('year_end', '>=', $startYear);
        }
        if ($endYear) {
            $query->where('year_start', '<=', $endYear);
        }
        return $query;
    }

    /**
     * 人気順ソート（閲覧数）
     */
    public function scopePopular($query)
    {
        return $query->orderBy('view_count', 'desc');
    }

    /**
     * 希少度順ソート
     */
    public function scopeByRarityOrder($query, $direction = 'desc')
    {
        return $query->orderBy('rarity_score', $direction);
    }

    /**
     * 検索スコープ
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'LIKE', "%{$term}%")
              ->orWhere('description', 'LIKE', "%{$term}%")
              ->orWhere('denomination', 'LIKE', "%{$term}%")
              ->orWhere('era', 'LIKE', "%{$term}%");
        });
    }

    /**
     * 最新の地金換算値を取得
     */
    public function getLatestMeltValue()
    {
        return $this->meltValues()
            ->orderBy('calculation_date', 'desc')
            ->first();
    }

    /**
     * 指定状態の最新市場価格を取得
     */
    public function getLatestMarketPrice($conditionId, $days = 30)
    {
        return $this->marketPriceRecords()
            ->where('condition_id', $conditionId)
            ->where('record_date', '>=', now()->subDays($days))
            ->orderBy('record_date', 'desc')
            ->first();
    }

    /**
     * 閲覧数を増加
     */
    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    /**
     * SEOタイトルまたは通常タイトルを取得
     */
    public function getDisplayTitleAttribute(): string
    {
        return $this->seo_title ?: $this->name;
    }

    /**
     * SEO説明文または通常説明文を取得
     */
    public function getDisplayDescriptionAttribute(): ?string
    {
        return $this->seo_description ?: $this->description;
    }

    /**
     * 発行年期間の表示
     */
    public function getYearRangeAttribute(): ?string
    {
        if ($this->year_start && $this->year_end) {
            return $this->year_start === $this->year_end 
                ? (string)$this->year_start 
                : "{$this->year_start}～{$this->year_end}";
        }
        if ($this->year_start) {
            return "{$this->year_start}～";
        }
        if ($this->year_end) {
            return "～{$this->year_end}";
        }
        return null;
    }

    /**
     * 希少度ランク表示
     */
    public function getRarityRankAttribute(): string
    {
        return match($this->rarity_score) {
            1, 2 => '一般的',
            3, 4 => 'やや希少',
            5, 6 => '希少',
            7, 8 => '大変希少',
            9, 10 => '超希少',
            default => '不明'
        };
    }

    /**
     * 地金を含むかチェック
     */
    public function hasPreciousMetal(): bool
    {
        return $this->activeCoinMetals()
            ->whereIn('metal_type', ['gold', 'silver', 'platinum'])
            ->exists();
    }
}