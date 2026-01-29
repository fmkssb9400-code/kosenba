<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'sort_order',
        'is_active',
        'seo_title',
        'seo_description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * このカテゴリに属する古銭
     */
    public function coins(): HasMany
    {
        return $this->hasMany(Coin::class);
    }

    /**
     * アクティブな古銭のみ取得
     */
    public function activeCoins(): HasMany
    {
        return $this->coins()->where('is_active', true);
    }

    /**
     * アクティブなカテゴリのスコープ
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * ソート順でソートするスコープ
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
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
}