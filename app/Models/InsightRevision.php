<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The history of a WWD Insights article: who did what and when (the audit log), with a copy of the text on saves
 * so an earlier version can be restored. Shared table `insight_revisions`. Rows are only added, never changed.
 */
class InsightRevision extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'insight_revisions';
    protected $primaryKey = 'revision_id';
    protected $fillable = ['article_id', 'user_id', 'action', 'note', 'title', 'body_html'];

    public const ACTIONS = [
        'created'     => 'Created',
        'saved'       => 'Saved',
        'published'   => 'Published',
        'scheduled'   => 'Scheduled',
        'unpublished' => 'Unpublished (back to draft)',
        'archived'    => 'Archived',
        'restored'    => 'Earlier version restored',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
