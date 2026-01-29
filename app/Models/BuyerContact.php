<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerContact extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'contact_type',
        'value',
        'label',
        'is_primary',
        'is_public',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_public' => 'boolean',
    ];

    /**
     * 買取業者とのリレーション
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    /**
     * 公開連絡先のみ
     */
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    /**
     * メイン連絡先のみ
     */
    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    /**
     * 連絡先種別でフィルタ
     */
    public function scopeByType($query, $type)
    {
        return $query->where('contact_type', $type);
    }

    /**
     * 連絡先種別名の取得
     */
    public function getContactTypeNameAttribute(): string
    {
        return match($this->contact_type) {
            'phone' => '電話番号',
            'email' => 'メールアドレス',
            'address' => '住所',
            'fax' => 'FAX',
            default => $this->contact_type
        };
    }

    /**
     * 表示用ラベルの取得
     */
    public function getDisplayLabelAttribute(): string
    {
        return $this->label ?: $this->contact_type_name;
    }

    /**
     * フォーマットされた値の取得
     */
    public function getFormattedValueAttribute(): string
    {
        return match($this->contact_type) {
            'phone' => $this->formatPhoneNumber($this->value),
            'email' => $this->value,
            'address' => $this->value,
            'fax' => $this->formatPhoneNumber($this->value),
            default => $this->value
        };
    }

    /**
     * 電話番号のフォーマット
     */
    private function formatPhoneNumber($number): string
    {
        // 数字のみを抽出
        $digits = preg_replace('/[^0-9]/', '', $number);
        
        // 携帯電話番号の場合
        if (preg_match('/^(090|080|070)/', $digits)) {
            return preg_replace('/^(090|080|070)(\d{4})(\d{4})$/', '$1-$2-$3', $digits);
        }
        
        // 固定電話番号の場合
        if (preg_match('/^0\d{9,10}$/', $digits)) {
            if (strlen($digits) === 10) {
                return preg_replace('/^(\d{2})(\d{4})(\d{4})$/', '$1-$2-$3', $digits);
            } else {
                return preg_replace('/^(\d{3})(\d{4})(\d{4})$/', '$1-$2-$3', $digits);
            }
        }
        
        // フリーダイヤルなど
        if (preg_match('/^0120/', $digits)) {
            return preg_replace('/^(0120)(\d{3})(\d{3})$/', '$1-$2-$3', $digits);
        }
        
        return $number; // フォーマットできない場合は元の値を返す
    }

    /**
     * リンク用URLの生成
     */
    public function getLinkUrlAttribute(): ?string
    {
        return match($this->contact_type) {
            'phone' => 'tel:' . preg_replace('/[^0-9]/', '', $this->value),
            'email' => 'mailto:' . $this->value,
            'address' => 'https://maps.google.com/maps?q=' . urlencode($this->value),
            default => null
        };
    }

    /**
     * アイコンクラスの取得
     */
    public function getIconClassAttribute(): string
    {
        return match($this->contact_type) {
            'phone' => 'fas fa-phone',
            'email' => 'fas fa-envelope',
            'address' => 'fas fa-map-marker-alt',
            'fax' => 'fas fa-fax',
            default => 'fas fa-info'
        };
    }

    /**
     * バリデーションルール
     */
    public static function getValidationRules($contactType = null): array
    {
        $rules = [
            'buyer_id' => 'required|exists:buyers,id',
            'contact_type' => 'required|in:phone,email,address,fax',
            'value' => 'required|string|max:300',
            'label' => 'nullable|string|max:100',
            'is_primary' => 'boolean',
            'is_public' => 'boolean',
        ];

        if ($contactType === 'email') {
            $rules['value'] = 'required|email|max:300';
        } elseif ($contactType === 'phone' || $contactType === 'fax') {
            $rules['value'] = 'required|string|regex:/^[0-9\-\(\)\+\s]+$/|max:20';
        }

        return $rules;
    }
}