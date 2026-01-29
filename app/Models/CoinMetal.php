<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoinMetal extends Model
{
    use HasFactory;

    protected $fillable = [
        'coin_id',
        'metal_type',
        'purity',
        'weight_grams',
        'is_active',
    ];

    protected $casts = [
        'purity' => 'decimal:3',
        'weight_grams' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    /**
     * 古銭とのリレーション
     */
    public function coin(): BelongsTo
    {
        return $this->belongsTo(Coin::class);
    }

    /**
     * アクティブなレコードのみ
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * 金属種別での検索
     */
    public function scopeByMetal($query, $metalType)
    {
        return $query->where('metal_type', $metalType);
    }

    /**
     * 貴金属のみ（金、銀、プラチナ）
     */
    public function scopePreciousMetals($query)
    {
        return $query->whereIn('metal_type', ['gold', 'silver', 'platinum']);
    }

    /**
     * 金属名の日本語表示
     */
    public function getMetalNameAttribute(): string
    {
        return match($this->metal_type) {
            'gold' => '金',
            'silver' => '銀',
            'platinum' => 'プラチナ',
            'copper' => '銅',
            default => $this->metal_type
        };
    }

    /**
     * 純金属重量を計算
     */
    public function getPureMetalWeightAttribute(): float
    {
        return round($this->weight_grams * $this->purity, 3);
    }

    /**
     * 指定日の地金価値を計算
     */
    public function calculateMeltValue($date = null): ?float
    {
        $date = $date ?: now()->toDateString();
        
        $rate = MetalRate::getRateForDate($this->metal_type, $date);
        if (!$rate) {
            return null;
        }

        return round($this->pure_metal_weight * $rate->rate_per_gram, 2);
    }

    /**
     * 最新の地金価値を計算
     */
    public function getCurrentMeltValue(): ?float
    {
        return $this->calculateMeltValue();
    }

    /**
     * 品位の表示形式
     */
    public function getPurityDisplayAttribute(): string
    {
        return number_format($this->purity, 3);
    }

    /**
     * 重量の表示形式
     */
    public function getWeightDisplayAttribute(): string
    {
        return number_format($this->weight_grams, 3) . 'g';
    }

    /**
     * 純金属重量の表示形式
     */
    public function getPureWeightDisplayAttribute(): string
    {
        return number_format($this->pure_metal_weight, 3) . 'g';
    }
}