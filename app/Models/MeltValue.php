<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeltValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'coin_id',
        'calculation_date',
        'total_value_yen',
        'gold_value_yen',
        'silver_value_yen',
        'platinum_value_yen',
        'copper_value_yen',
    ];

    protected $casts = [
        'calculation_date' => 'date',
        'total_value_yen' => 'decimal:2',
        'gold_value_yen' => 'decimal:2',
        'silver_value_yen' => 'decimal:2',
        'platinum_value_yen' => 'decimal:2',
        'copper_value_yen' => 'decimal:2',
    ];

    /**
     * 古銭とのリレーション
     */
    public function coin(): BelongsTo
    {
        return $this->belongsTo(Coin::class);
    }

    /**
     * 日付範囲での検索スコープ
     */
    public function scopeDateRange($query, $startDate, $endDate = null)
    {
        $query->where('calculation_date', '>=', $startDate);
        if ($endDate) {
            $query->where('calculation_date', '<=', $endDate);
        }
        return $query;
    }

    /**
     * 最新の値から順に取得
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('calculation_date', 'desc');
    }

    /**
     * 指定古銭の最新地金換算値を取得
     */
    public static function getLatestForCoin($coinId)
    {
        return static::where('coin_id', $coinId)
            ->orderBy('calculation_date', 'desc')
            ->first();
    }

    /**
     * 指定古銭の価格推移データを取得
     */
    public static function getPriceHistoryForCoin($coinId, $days = 30)
    {
        return static::where('coin_id', $coinId)
            ->where('calculation_date', '>=', now()->subDays($days))
            ->orderBy('calculation_date')
            ->get();
    }

    /**
     * 貴金属価値の合計
     */
    public function getPreciousMetalValueAttribute(): float
    {
        return $this->gold_value_yen + $this->silver_value_yen + $this->platinum_value_yen;
    }

    /**
     * 金の割合（パーセント）
     */
    public function getGoldPercentageAttribute(): float
    {
        return $this->total_value_yen > 0 
            ? round(($this->gold_value_yen / $this->total_value_yen) * 100, 1)
            : 0;
    }

    /**
     * 銀の割合（パーセント）
     */
    public function getSilverPercentageAttribute(): float
    {
        return $this->total_value_yen > 0 
            ? round(($this->silver_value_yen / $this->total_value_yen) * 100, 1)
            : 0;
    }

    /**
     * プラチナの割合（パーセント）
     */
    public function getPlatinumPercentageAttribute(): float
    {
        return $this->total_value_yen > 0 
            ? round(($this->platinum_value_yen / $this->total_value_yen) * 100, 1)
            : 0;
    }

    /**
     * 前回からの変動額を取得
     */
    public function getChangeAmountAttribute(): ?float
    {
        $previous = static::where('coin_id', $this->coin_id)
            ->where('calculation_date', '<', $this->calculation_date)
            ->orderBy('calculation_date', 'desc')
            ->first();

        return $previous ? $this->total_value_yen - $previous->total_value_yen : null;
    }

    /**
     * 前回からの変動率（パーセント）
     */
    public function getChangeRateAttribute(): ?float
    {
        $previous = static::where('coin_id', $this->coin_id)
            ->where('calculation_date', '<', $this->calculation_date)
            ->orderBy('calculation_date', 'desc')
            ->first();

        if (!$previous || $previous->total_value_yen == 0) {
            return null;
        }

        return round((($this->total_value_yen - $previous->total_value_yen) / $previous->total_value_yen) * 100, 2);
    }

    /**
     * 金額の表示形式
     */
    public function getFormattedTotalValueAttribute(): string
    {
        return '¥' . number_format($this->total_value_yen, 0);
    }

    /**
     * 各金属価値の配列を取得
     */
    public function getMetalValuesAttribute(): array
    {
        return [
            'gold' => [
                'name' => '金',
                'value' => $this->gold_value_yen,
                'percentage' => $this->gold_percentage,
                'formatted' => '¥' . number_format($this->gold_value_yen, 0),
            ],
            'silver' => [
                'name' => '銀',
                'value' => $this->silver_value_yen,
                'percentage' => $this->silver_percentage,
                'formatted' => '¥' . number_format($this->silver_value_yen, 0),
            ],
            'platinum' => [
                'name' => 'プラチナ',
                'value' => $this->platinum_value_yen,
                'percentage' => $this->platinum_percentage,
                'formatted' => '¥' . number_format($this->platinum_value_yen, 0),
            ],
            'copper' => [
                'name' => '銅',
                'value' => $this->copper_value_yen,
                'percentage' => $this->total_value_yen > 0 ? round(($this->copper_value_yen / $this->total_value_yen) * 100, 1) : 0,
                'formatted' => '¥' . number_format($this->copper_value_yen, 0),
            ],
        ];
    }
}