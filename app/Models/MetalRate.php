<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetalRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'metal_type',
        'rate_date',
        'rate_per_gram',
        'source',
    ];

    protected $casts = [
        'rate_date' => 'date',
        'rate_per_gram' => 'decimal:2',
    ];

    /**
     * 金属種別での検索スコープ
     */
    public function scopeByMetal($query, $metalType)
    {
        return $query->where('metal_type', $metalType);
    }

    /**
     * 日付範囲での検索スコープ
     */
    public function scopeDateRange($query, $startDate, $endDate = null)
    {
        $query->where('rate_date', '>=', $startDate);
        if ($endDate) {
            $query->where('rate_date', '<=', $endDate);
        }
        return $query;
    }

    /**
     * 最新の相場を取得するスコープ
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('rate_date', 'desc');
    }

    /**
     * 指定金属の最新相場を取得
     */
    public static function getLatestRate($metalType)
    {
        return static::byMetal($metalType)
            ->orderBy('rate_date', 'desc')
            ->first();
    }

    /**
     * 指定日の相場を取得（該当日がなければ直近の過去データ）
     */
    public static function getRateForDate($metalType, $date)
    {
        $targetDate = Carbon::parse($date);
        
        return static::byMetal($metalType)
            ->where('rate_date', '<=', $targetDate)
            ->orderBy('rate_date', 'desc')
            ->first();
    }

    /**
     * 全ての金属の最新相場を一括取得
     */
    public static function getAllLatestRates()
    {
        return static::select('metal_type', 'rate_per_gram', 'rate_date')
            ->whereIn('id', function ($query) {
                $query->selectRaw('MAX(id)')
                    ->from('metal_rates')
                    ->groupBy('metal_type');
            })
            ->get()
            ->keyBy('metal_type');
    }

    /**
     * 価格推移データを取得
     */
    public static function getPriceHistory($metalType, $days = 30)
    {
        return static::byMetal($metalType)
            ->where('rate_date', '>=', now()->subDays($days))
            ->orderBy('rate_date')
            ->get();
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
     * 前回からの変動率を計算
     */
    public function getChangeRateAttribute(): ?float
    {
        $previous = static::byMetal($this->metal_type)
            ->where('rate_date', '<', $this->rate_date)
            ->orderBy('rate_date', 'desc')
            ->first();

        if (!$previous || $previous->rate_per_gram == 0) {
            return null;
        }

        return (($this->rate_per_gram - $previous->rate_per_gram) / $previous->rate_per_gram) * 100;
    }
}