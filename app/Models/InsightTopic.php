<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * WWD Insights topics (Business Guides, Technology & Innovation, ...). Shared table `insight_topics`, created by the
 * directory project's database/sql/2026_11_30_create_insights.sql (no migration). Shown at /insights/category/{slug}.
 * ICONS and COLORS are the same lists as the directory site's App\Models\InsightTopic: keep both in step.
 */
class InsightTopic extends Model
{
    protected $table = 'insight_topics';
    protected $primaryKey = 'topic_id';
    protected $fillable = [
        'name', 'slug', 'description', 'icon', 'color', 'seo_title', 'seo_description', 'sort_order', 'is_active', 'updated_by',
    ];
    protected $casts = ['is_active' => 'boolean'];

    /** Icon name => SVG inner markup (24×24, stroke). */
    public const ICONS = [
        'book'    => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M8 7h7M8 11h5"/>',
        'star'    => '<path d="m12 3 2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.6 6.7 19.4l1.2-6L3.4 9.3l6-.7z"/>',
        'trend'   => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'chip'    => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
        'factory' => '<path d="M3 21V10l6 4V10l6 4V6l6 4v11z"/><path d="M7 17h2M12 17h2M17 17h2"/>',
        'scale'   => '<path d="M12 3v18M5 21h14M6 7h12M6 7l-3 7a3 3 0 0 0 6 0zM18 7l-3 7a3 3 0 0 0 6 0z"/>',
        'rocket'  => '<path d="M12 15l-3-3c1-4 4-8 10-9-1 6-5 9-9 10z"/><path d="M9 12l-4 1-2 4 5-1M12 15l-1 4-4 2 1-5"/>',
        'globe'   => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'shield'  => '<path d="M12 3 4 6v6c0 4.5 3.4 7.7 8 9 4.6-1.3 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'chat'    => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>',
    ];

    /** Colour name => [label, tint (background), ink (icon and text)]. */
    public const COLORS = [
        'blue'   => ['Blue', '#E1ECF6', '#1F5A85'],
        'red'    => ['Red', '#FBE6E0', '#C2332F'],
        'green'  => ['Green', '#E3EFEA', '#1E5E4A'],
        'purple' => ['Purple', '#ECE8F7', '#4B3C8F'],
        'teal'   => ['Teal', '#DFEFF3', '#1C6275'],
        'slate'  => ['Slate', '#E9EDF2', '#334155'],
        'gold'   => ['Gold', '#F3EDD9', '#6E5A12'],
        'brown'  => ['Brown', '#F3EADF', '#7A4E2A'],
    ];

    public function icon_svg(string $class = ''): string
    {
        return '<svg class="' . $class . '" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . (self::ICONS[$this->icon] ?? self::ICONS['book']) . '</svg>';
    }

    /** [tint, ink] for this topic. */
    public function colors(): array
    {
        $c = self::COLORS[$this->color] ?? self::COLORS['blue'];
        return [$c[1], $c[2]];
    }
}
