<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Condition extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'grade_numeric',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'grade_numeric' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * この保存状態に関連する市場価格記録
     */
    public function marketPriceRecords(): HasMany
    {
        return $this->hasMany(MarketPriceRecord::class);
    }

    /**
     * アクティブな状態のスコープ
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * グレード順でソートするスコープ
     */
    public function scopeByGrade($query, $direction = 'desc')
    {
        return $query->orderBy('grade_numeric', $direction);
    }

    /**
     * ソート順でソートするスコープ
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('grade_numeric', 'desc');
    }

    /**
     * 指定した古銭の最新価格を取得
     */
    public function getLatestPriceForCoin($coinId, $days = 30)
    {
        return $this->marketPriceRecords()
            ->where('coin_id', $coinId)
            ->where('record_date', '>=', now()->subDays($days))
            ->orderBy('record_date', 'desc')
            ->first();
    }
}