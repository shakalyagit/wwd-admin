<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Images for WWD Insights (featured images, images in articles, author photos). Shared table `insight_images`.
 * Files: shared disk insights/{file_name}-{width}.jpg (and .webp when the server can make WebP), one per saved width.
 */
class InsightImage extends Model
{
    protected $table = 'insight_images';
    protected $primaryKey = 'image_id';
    protected $fillable = [
        'file_name', 'widths', 'has_webp', 'width', 'height', 'size_bytes', 'original_name', 'title', 'alt_text', 'caption', 'uploaded_by',
    ];
    protected $casts = ['has_webp' => 'boolean'];

    /** @return int[] saved widths, smallest first */
    public function width_list(): array
    {
        $list = array_map('intval', array_filter(explode(',', (string) $this->widths)));
        sort($list);
        return $list;
    }

    /** Public URL of one saved width (the closest one at or above $want, else the largest). */
    public function url(int $want = 960, string $ext = 'jpg'): string
    {
        $widths = $this->width_list();
        $pick = end($widths) ?: $this->width;
        foreach ($widths as $w) {
            if ($w >= $want) {
                $pick = $w;
                break;
            }
        }
        return \App\Helpers\InsightLinks::upload_url($this->file_name . '-' . $pick . '.' . $ext);
    }

    /** Every file this image uses on the shared disk (relative to the disk root). */
    public function files(): array
    {
        $files = [];
        foreach ($this->width_list() as $w) {
            $files[] = 'insights/' . $this->file_name . '-' . $w . '.jpg';
            if ($this->has_webp) {
                $files[] = 'insights/' . $this->file_name . '-' . $w . '.webp';
            }
        }
        return $files;
    }
}
