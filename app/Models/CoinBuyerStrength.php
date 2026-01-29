<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoinBuyerStrength extends Model
{
    use HasFactory;

    protected $fillable = [
        'coin_id',
        'buyer_id',
        'strength_level',
        'specialization_note',
        'last_updated',
        'is_active',
    ];

    protected $casts = [
        'last_updated' => 'date',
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
     * 買取業者とのリレーション
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /**
     * アクティブなレコードのスコープ
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * 得意度レベルでフィルタ
     */
    public function scopeByStrengthLevel($query, $level)
    {
        return $query->where('strength_level', $level);
    }

    /**
     * 高い得意度のみ（Expert/High）
     */
    public function scopeHighStrength($query)
    {
        return $query->whereIn('strength_level', ['expert', 'high']);
    }

    /**
     * 得意度レベルの表示名
     */
    public function getStrengthLevelNameAttribute(): string
    {
        return match($this->strength_level) {
            'expert' => 'エキスパート',
            'high' => '高い',
            'medium' => '普通',
            'low' => '低い',
            default => $this->strength_level
        };
    }

    /**
     * 得意度スコア（数値）
     */
    public function getStrengthScoreAttribute(): int
    {
        return match($this->strength_level) {
            'expert' => 4,
            'high' => 3,
            'medium' => 2,
            'low' => 1,
            default => 0
        };
    }

    /**
     * 得意度の色クラス
     */
    public function getStrengthColorClassAttribute(): string
    {
        return match($this->strength_level) {
            'expert' => 'text-purple-600 bg-purple-100',
            'high' => 'text-blue-600 bg-blue-100',
            'medium' => 'text-green-600 bg-green-100',
            'low' => 'text-gray-600 bg-gray-100',
            default => 'text-gray-400 bg-gray-50'
        };
    }

    /**
     * バッジ表示用のクラス
     */
    public function getBadgeClassAttribute(): string
    {
        return match($this->strength_level) {
            'expert' => 'badge badge-purple',
            'high' => 'badge badge-blue', 
            'medium' => 'badge badge-green',
            'low' => 'badge badge-gray',
            default => 'badge badge-default'
        };
    }

    /**
     * 推奨度（0-100）
     */
    public function getRecommendationScoreAttribute(): int
    {
        $baseScore = $this->strength_score * 20; // 20, 40, 60, 80
        
        // 買取業者の評価も考慮
        $buyerRating = $this->buyer->rating_score ?? 0;
        $ratingBonus = $buyerRating * 4; // 0-20のボーナス
        
        return min(100, $baseScore + $ratingBonus);
    }

    /**
     * 最終更新からの日数
     */
    public function getDaysSinceUpdateAttribute(): ?int
    {
        return $this->last_updated 
            ? now()->diffInDays($this->last_updated) 
            : null;
    }

    /**
     * 情報の新しさスコア
     */
    public function getFreshnessScoreAttribute(): int
    {
        if (!$this->last_updated) {
            return 0;
        }
        
        $daysSince = $this->days_since_update;
        
        if ($daysSince <= 30) return 100;
        if ($daysSince <= 90) return 80;
        if ($daysSince <= 180) return 60;
        if ($daysSince <= 365) return 40;
        return 20;
    }

    /**
     * 対応力の総合評価
     */
    public function getOverallRatingAttribute(): int
    {
        $strengthWeight = 0.6;
        $freshnessWeight = 0.4;
        
        return round(
            $this->recommendation_score * $strengthWeight +
            $this->freshness_score * $freshnessWeight
        );
    }

    /**
     * 専門性の詳細が設定されているかチェック
     */
    public function hasSpecializationNote(): bool
    {
        return !empty($this->specialization_note);
    }

    /**
     * 表示用の専門性メモ
     */
    public function getDisplaySpecializationNoteAttribute(): ?string
    {
        return $this->specialization_note ?: null;
    }

    /**
     * 古銭カテゴリ別の得意業者を取得
     */
    public static function getExpertsByCategory($categoryId, $limit = 5)
    {
        return static::join('coins', 'coin_buyer_strengths.coin_id', '=', 'coins.id')
            ->join('buyers', 'coin_buyer_strengths.buyer_id', '=', 'buyers.id')
            ->where('coins.category_id', $categoryId)
            ->where('coin_buyer_strengths.is_active', true)
            ->where('buyers.is_active', true)
            ->whereIn('coin_buyer_strengths.strength_level', ['expert', 'high'])
            ->select('buyers.*', 'coin_buyer_strengths.strength_level')
            ->distinct()
            ->orderByRaw("FIELD(coin_buyer_strengths.strength_level, 'expert', 'high')")
            ->orderBy('buyers.rating_score', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * 指定業者の得意分野トップ古銭を取得
     */
    public static function getTopCoinsForBuyer($buyerId, $limit = 10)
    {
        return static::with(['coin.category'])
            ->where('buyer_id', $buyerId)
            ->where('is_active', true)
            ->whereIn('strength_level', ['expert', 'high'])
            ->orderByRaw("FIELD(strength_level, 'expert', 'high')")
            ->orderBy('last_updated', 'desc')
            ->limit($limit)
            ->get();
    }
}