<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buyer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'company_type',
        'description',
        'strengths',
        'website_url',
        'business_hours',
        'established_year',
        'license_number',
        'rating_score',
        'review_count',
        'is_featured',
        'is_active',
        'seo_title',
        'seo_description',
    ];

    protected $casts = [
        'established_year' => 'integer',
        'rating_score' => 'decimal:2',
        'review_count' => 'integer',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * 連絡先情報とのリレーション
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(BuyerContact::class);
    }

    /**
     * 公開連絡先のみ
     */
    public function publicContacts(): HasMany
    {
        return $this->contacts()->where('is_public', true);
    }

    /**
     * メイン連絡先のみ
     */
    public function primaryContacts(): HasMany
    {
        return $this->contacts()->where('is_primary', true);
    }

    /**
     * 古銭との多対多リレーション
     */
    public function coins(): BelongsToMany
    {
        return $this->belongsToMany(Coin::class, 'coin_buyer_strengths')
            ->withPivot(['strength_level', 'specialization_note', 'last_updated', 'is_active'])
            ->withTimestamps();
    }

    /**
     * 得意分野の古銭（Expert/Highレベルのみ）
     */
    public function expertiseCoins(): BelongsToMany
    {
        return $this->coins()->wherePivotIn('strength_level', ['expert', 'high']);
    }

    /**
     * アクティブな買取業者のスコープ
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * 注目業者のスコープ
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * 業者種別でフィルタ
     */
    public function scopeByType($query, $type)
    {
        return $query->where('company_type', $type);
    }

    /**
     * 評価順でソート
     */
    public function scopeByRating($query, $direction = 'desc')
    {
        return $query->orderBy('rating_score', $direction);
    }

    /**
     * 検索スコープ
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'LIKE', "%{$term}%")
              ->orWhere('description', 'LIKE', "%{$term}%")
              ->orWhere('strengths', 'LIKE', "%{$term}%");
        });
    }

    /**
     * 指定古銭への対応力を取得
     */
    public function getStrengthForCoin($coinId)
    {
        return $this->coins()->where('coin_id', $coinId)->first()?->pivot;
    }

    /**
     * 業者種別の表示名
     */
    public function getCompanyTypeNameAttribute(): string
    {
        return match($this->company_type) {
            'individual' => '個人事業',
            'company' => '企業',
            'chain' => 'チェーン店',
            default => $this->company_type
        };
    }

    /**
     * 評価の星表示
     */
    public function getStarRatingAttribute(): string
    {
        $fullStars = floor($this->rating_score);
        $hasHalfStar = $this->rating_score - $fullStars >= 0.5;
        $emptyStars = 5 - $fullStars - ($hasHalfStar ? 1 : 0);

        return str_repeat('★', $fullStars) . 
               ($hasHalfStar ? '☆' : '') . 
               str_repeat('☆', $emptyStars);
    }

    /**
     * 設立年数
     */
    public function getYearsInBusinessAttribute(): ?int
    {
        return $this->established_year ? now()->year - $this->established_year : null;
    }

    /**
     * SEOタイトルまたは通常タイトル
     */
    public function getDisplayTitleAttribute(): string
    {
        return $this->seo_title ?: $this->name;
    }

    /**
     * SEO説明文または通常説明文
     */
    public function getDisplayDescriptionAttribute(): ?string
    {
        return $this->seo_description ?: $this->description;
    }

    /**
     * 電話番号を取得
     */
    public function getPhoneNumber(): ?string
    {
        return $this->contacts()
            ->where('contact_type', 'phone')
            ->where('is_primary', true)
            ->first()?->value ?: 
            $this->contacts()
                ->where('contact_type', 'phone')
                ->first()?->value;
    }

    /**
     * メールアドレスを取得
     */
    public function getEmailAddress(): ?string
    {
        return $this->contacts()
            ->where('contact_type', 'email')
            ->where('is_primary', true)
            ->first()?->value ?: 
            $this->contacts()
                ->where('contact_type', 'email')
                ->first()?->value;
    }

    /**
     * 住所を取得
     */
    public function getAddress(): ?string
    {
        return $this->contacts()
            ->where('contact_type', 'address')
            ->where('is_primary', true)
            ->first()?->value ?: 
            $this->contacts()
                ->where('contact_type', 'address')
                ->first()?->value;
    }

    /**
     * 信頼度スコアを計算
     */
    public function getTrustScoreAttribute(): int
    {
        $score = 0;
        
        // 基本情報の充実度
        if ($this->license_number) $score += 20;
        if ($this->established_year) $score += 15;
        if ($this->website_url) $score += 10;
        
        // 評価・レビュー
        if ($this->review_count > 0) {
            $score += min(25, $this->review_count * 2);
        }
        
        // レーティング
        $score += $this->rating_score * 6;
        
        return min(100, $score);
    }
}