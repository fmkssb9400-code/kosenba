<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'featured_image_url',
        'author',
        'status',
        'published_at',
        'view_count',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'is_featured',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'view_count' => 'integer',
        'is_featured' => 'boolean',
    ];

    /**
     * 公開済み記事のスコープ
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
                     ->where('published_at', '<=', now());
    }

    /**
     * カテゴリでフィルタ
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * 注目記事のスコープ
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * 公開日順でソート
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('published_at', 'desc');
    }

    /**
     * 人気順でソート
     */
    public function scopePopular($query)
    {
        return $query->orderBy('view_count', 'desc');
    }

    /**
     * 検索スコープ
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'LIKE', "%{$term}%")
              ->orWhere('excerpt', 'LIKE', "%{$term}%")
              ->orWhere('content', 'LIKE', "%{$term}%")
              ->orWhere('seo_keywords', 'LIKE', "%{$term}%");
        });
    }

    /**
     * 関連記事を取得
     */
    public function getRelatedArticles($limit = 5)
    {
        return static::published()
            ->where('id', '!=', $this->id)
            ->where(function ($query) {
                $query->where('category', $this->category)
                      ->orWhere(function ($q) {
                          if ($this->seo_keywords) {
                              $keywords = explode(',', $this->seo_keywords);
                              foreach ($keywords as $keyword) {
                                  $keyword = trim($keyword);
                                  if (!empty($keyword)) {
                                      $q->orWhere('seo_keywords', 'LIKE', "%{$keyword}%");
                                  }
                              }
                          }
                      });
            })
            ->orderBy('view_count', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * 閲覧数を増加
     */
    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    /**
     * カテゴリ名の表示
     */
    public function getCategoryNameAttribute(): string
    {
        return match($this->category) {
            'basic' => '古銭基礎知識',
            'history' => '古銭の歴史',
            'guide' => '買取ガイド',
            'market' => '相場情報',
            'identification' => '鑑定・識別',
            'news' => 'ニュース',
            default => $this->category
        };
    }

    /**
     * ステータスの表示名
     */
    public function getStatusNameAttribute(): string
    {
        return match($this->status) {
            'draft' => '下書き',
            'published' => '公開中',
            'archived' => 'アーカイブ',
            default => $this->status
        };
    }

    /**
     * 公開状態かチェック
     */
    public function isPublished(): bool
    {
        return $this->status === 'published' && 
               $this->published_at && 
               $this->published_at->isPast();
    }

    /**
     * 読了時間を計算（分）
     */
    public function getReadingTimeAttribute(): int
    {
        $wordCount = str_word_count(strip_tags($this->content));
        $readingSpeed = 200; // 1分間に読める単語数
        return max(1, ceil($wordCount / $readingSpeed));
    }

    /**
     * SEOタイトルまたは通常タイトル
     */
    public function getDisplayTitleAttribute(): string
    {
        return $this->seo_title ?: $this->title;
    }

    /**
     * SEO説明文または抜粋
     */
    public function getDisplayDescriptionAttribute(): ?string
    {
        return $this->seo_description ?: $this->excerpt;
    }

    /**
     * 抜粋の自動生成
     */
    public function getAutoExcerptAttribute(): string
    {
        if ($this->excerpt) {
            return $this->excerpt;
        }
        
        $content = strip_tags($this->content);
        return Str::limit($content, 200);
    }

    /**
     * 公開日の表示形式
     */
    public function getFormattedPublishedAtAttribute(): string
    {
        if (!$this->published_at) {
            return '未公開';
        }
        
        return $this->published_at->format('Y年m月d日');
    }

    /**
     * 相対的な公開時間
     */
    public function getPublishedAtHumanAttribute(): string
    {
        if (!$this->published_at) {
            return '未公開';
        }
        
        return $this->published_at->diffForHumans();
    }

    /**
     * 本文のプレビュー
     */
    public function getContentPreviewAttribute(): string
    {
        return Str::limit(strip_tags($this->content), 300);
    }

    /**
     * キーワード配列を取得
     */
    public function getKeywordsArrayAttribute(): array
    {
        if (!$this->seo_keywords) {
            return [];
        }
        
        return array_map('trim', explode(',', $this->seo_keywords));
    }

    /**
     * アイキャッチ画像があるかチェック
     */
    public function hasFeaturedImage(): bool
    {
        return !empty($this->featured_image_url);
    }

    /**
     * スラッグを自動生成
     */
    public function generateSlug(): string
    {
        $baseSlug = Str::slug($this->title);
        $slug = $baseSlug;
        $counter = 1;
        
        while (static::where('slug', $slug)->where('id', '!=', $this->id)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }

    /**
     * 人気記事を取得
     */
    public static function getPopularArticles($limit = 10, $days = 30)
    {
        return static::published()
            ->where('published_at', '>=', now()->subDays($days))
            ->orderBy('view_count', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * カテゴリ別記事一覧を取得
     */
    public static function getArticlesByCategory()
    {
        return static::published()
            ->selectRaw('category, COUNT(*) as count')
            ->groupBy('category')
            ->orderBy('count', 'desc')
            ->get();
    }

    /**
     * 月別アーカイブを取得
     */
    public static function getMonthlyArchive()
    {
        return static::published()
            ->selectRaw('YEAR(published_at) as year, MONTH(published_at) as month, COUNT(*) as count')
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(12)
            ->get();
    }
}