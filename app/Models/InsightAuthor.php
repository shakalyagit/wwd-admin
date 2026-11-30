<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * WWD Insights authors and expert reviewers: real, named people. Shared table `insight_authors` (see InsightTopic).
 * Public page: /insights/author/{slug}. Credentials hold only qualifications that can be checked.
 */
class InsightAuthor extends Model
{
    protected $table = 'insight_authors';
    protected $primaryKey = 'author_id';
    protected $fillable = [
        'user_id', 'name', 'slug', 'job_title', 'bio', 'photo_id', 'website_url', 'linkedin_url', 'other_links',
        'credentials', 'is_active', 'updated_by',
    ];
    protected $casts = ['is_active' => 'boolean'];

    public function photo()
    {
        return $this->belongsTo(InsightImage::class, 'photo_id', 'image_id');
    }

    /** Two letters for the round placeholder when there is no photo. */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $last) ?: '?';
    }
}
