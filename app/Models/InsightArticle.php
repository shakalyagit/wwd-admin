<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A WWD Insights article. Shared table `insight_articles` (see InsightTopic). Public at /insights/{slug} on the
 * directory site once its status is scheduled or published and published_at (UTC) has passed: no cron needed.
 * Phase 1 uses draft, scheduled, published and archived; the review statuses come in Phase 2.
 */
class InsightArticle extends Model
{
    protected $table = 'insight_articles';
    protected $primaryKey = 'article_id';
    protected $fillable = [
        'title', 'slug', 'excerpt', 'body_html', 'body_text', 'reading_minutes', 'topic_id', 'author_id', 'reviewer_id',
        'reviewer_note', 'image_id', 'status', 'status_note', 'published_at', 'content_updated_at', 'is_featured',
        'featured_order', 'seo_title', 'seo_description', 'canonical_url', 'og_title', 'og_description', 'og_image_id',
        'robots', 'created_by', 'updated_by',
    ];
    protected $casts = [
        'published_at'       => 'datetime',
        'content_updated_at' => 'datetime',
        'is_featured'        => 'boolean',
    ];

    public const STATUSES = [
        'draft'          => 'Draft',
        'pending_review' => 'Waiting for review',
        'approved'       => 'Approved',
        'scheduled'      => 'Scheduled',
        'published'      => 'Published',
        'rejected'       => 'Returned for changes',
        'archived'       => 'Archived',
    ];

    /** Addresses an article can't use: they are Insights pages of their own. */
    public const RESERVED_SLUGS = ['category', 'tag', 'author', 'search', 'newsletter', 'preview', 'page', 'feed'];

    public function topic()
    {
        return $this->belongsTo(InsightTopic::class, 'topic_id', 'topic_id');
    }

    public function author()
    {
        return $this->belongsTo(InsightAuthor::class, 'author_id', 'author_id');
    }

    public function image()
    {
        return $this->belongsTo(InsightImage::class, 'image_id', 'image_id');
    }

    public function revisions()
    {
        return $this->hasMany(InsightRevision::class, 'article_id', 'article_id')->orderByDesc('revision_id');
    }

    /** Is it on the public site right now? */
    public function is_live(): bool
    {
        return in_array($this->status, ['scheduled', 'published'], true) && $this->published_at && $this->published_at->lte(now());
    }

    /** live, scheduled, or the stored status: what the public site does with it now. */
    public function public_state(): string
    {
        if (in_array($this->status, ['scheduled', 'published'], true) && $this->published_at) {
            return $this->published_at->lte(now()) ? 'live' : 'scheduled';
        }
        return $this->status;
    }

    /** The article's address on the public site. */
    public function public_url(): string
    {
        return \App\Helpers\InsightLinks::site_url('insights/' . $this->slug);
    }
}
