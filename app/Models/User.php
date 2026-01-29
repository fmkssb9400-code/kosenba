<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    /**
     * アクティブなユーザーのスコープ
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * ロール別フィルタリング
     */
    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    /**
     * 管理者権限チェック
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * 編集権限チェック
     */
    public function isEditor(): bool
    {
        return in_array($this->role, ['admin', 'editor']);
    }

    /**
     * 閲覧権限チェック
     */
    public function canView(): bool
    {
        return in_array($this->role, ['admin', 'editor', 'viewer']);
    }

    /**
     * 最終ログイン時刻を更新
     */
    public function updateLastLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }
}