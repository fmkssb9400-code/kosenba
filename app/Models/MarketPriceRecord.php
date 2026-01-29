<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketPriceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'coin_id',
        'condition_id',
        'record_date',
        'price_min',
        'price_max',
        'price_average',
        'sample_count',
        'data_source',
        'note',
        'is_verified',
    ];

    protected $casts = [
        'record_date' => 'date',
        'price_min' => 'decimal:2',
        'price_max' => 'decimal:2',
        'price_average' => 'decimal:2',
        'sample_count' => 'integer',
        'is_verified' => 'boolean',
    ];

    /**
     * 古銭とのリレーション
     */
    public function coin(): BelongsTo
    {
        return $this->belongsTo(Coin::class);
    }

    /**
     * 保存状態とのリレーション
     */
    public function condition(): BelongsTo
    {
        return $this->belongsTo(Condition::class);
    }

    /**
     * 検証済みレコードのみ
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * 日付範囲での検索
     */
    public function scopeDateRange($query, $startDate, $endDate = null)
    {
        $query->where('record_date', '>=', $startDate);
        if ($endDate) {
            $query->where('record_date', '<=', $endDate);
        }
        return $query;
    }

    /**
     * 最新順でソート
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('record_date', 'desc');
    }

    /**
     * 古銭・状態・期間を指定して価格記録を取得
     */
    public static function getPriceHistory($coinId, $conditionId, $days = 30)
    {
        return static::where('coin_id', $coinId)
            ->where('condition_id', $conditionId)
            ->where('record_date', '>=', now()->subDays($days))
            ->orderBy('record_date')
            ->get();
    }

    /**
     * 古銭の最新価格を全状態分取得
     */
    public static function getLatestPricesForCoin($coinId, $days = 30)
    {
        return static::where('coin_id', $coinId)
            ->where('record_date', '>=', now()->subDays($days))
            ->with('condition')
            ->orderBy('record_date', 'desc')
            ->get()
            ->unique('condition_id')
            ->values();
    }

    /**
     * 価格レンジの表示
     */
    public function getPriceRangeAttribute(): string
    {
        if ($this->price_min && $this->price_max) {
            if ($this->price_min == $this->price_max) {
                return '¥' . number_format($this->price_min, 0);
            } else {
                return '¥' . number_format($this->price_min, 0) . ' ～ ¥' . number_format($this->price_max, 0);
            }
        } elseif ($this->price_average) {
            return '¥' . number_format($this->price_average, 0) . '（平均）';
        }
        return '価格情報なし';
    }

    /**
     * 参考価格の取得（平均 > 最小最大の中央値 > 最大値 > 最小値の優先度）
     */
    public function getReferencePrice(): ?float
    {
        if ($this->price_average) {
            return $this->price_average;
        } elseif ($this->price_min && $this->price_max) {
            return ($this->price_min + $this->price_max) / 2;
        } elseif ($this->price_max) {
            return $this->price_max;
        } elseif ($this->price_min) {
            return $this->price_min;
        }
        return null;
    }

    /**
     * 前回記録からの変動率
     */
    public function getChangeRateAttribute(): ?float
    {
        $previous = static::where('coin_id', $this->coin_id)
            ->where('condition_id', $this->condition_id)
            ->where('record_date', '<', $this->record_date)
            ->orderBy('record_date', 'desc')
            ->first();

        if (!$previous) {
            return null;
        }

        $currentPrice = $this->getReferencePrice();
        $previousPrice = $previous->getReferencePrice();

        if (!$currentPrice || !$previousPrice || $previousPrice == 0) {
            return null;
        }

        return round((($currentPrice - $previousPrice) / $previousPrice) * 100, 2);
    }

    /**
     * サンプル数による信頼度ランク
     */
    public function getReliabilityRankAttribute(): string
    {
        if ($this->sample_count >= 10) {
            return '高';
        } elseif ($this->sample_count >= 5) {
            return '中';
        } elseif ($this->sample_count >= 1) {
            return '低';
        }
        return '不明';
    }

    /**
     * 価格情報の有効性チェック
     */
    public function hasValidPrice(): bool
    {
        return $this->price_min || $this->price_max || $this->price_average;
    }

    /**
     * データソースの表示形式
     */
    public function getFormattedDataSourceAttribute(): string
    {
        return $this->data_source ?: '不明';
    }
}