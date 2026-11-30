<?php

namespace App\Helpers;

use App\Models\InsightImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Saves WWD Insights images to the shared disk (wwdbucket/insights/), the same way as home banners: every upload is
 * re-drawn as a fresh JPEG (which drops anything hidden in the file), at a few widths for responsive images, plus
 * WebP copies when the server's GD can make them. The directory site picks the width each screen needs.
 */
class InsightImages
{
    public const ARTICLE_WIDTHS = [480, 960, 1600];
    public const PHOTO_SIZE = 400;          // author photos: square
    public const MAX_UPLOAD_KB = 8192;
    public const MIMES = 'jpg,jpeg,png,webp';

    /** An image for an article (featured image or one inside the text). */
    public static function save_article_image(UploadedFile $file, array $meta = []): InsightImage
    {
        $manager = new ImageManager(new Driver());
        $source = $manager->read($file->getRealPath());
        $name = self::new_name();
        $widths = array_values(array_unique(array_map(fn ($w) => min($w, $source->width()), self::ARTICLE_WIDTHS)));
        $webp = self::can_webp();
        $bytes = 0;
        $height = $source->height();

        foreach ($widths as $w) {
            $image = $manager->read($file->getRealPath())->scaleDown(width: $w);
            $height = $image->height();
            $jpg = (string) $image->toJpeg(quality: 80, progressive: true, strip: true);
            Storage::disk('shared')->put('insights/' . $name . '-' . $w . '.jpg', $jpg);
            $bytes += strlen($jpg);
            if ($webp) {
                Storage::disk('shared')->put('insights/' . $name . '-' . $w . '.webp', (string) $image->toWebp(quality: 78, strip: true));
            }
        }

        return InsightImage::create([
            'file_name'     => $name,
            'widths'        => implode(',', $widths),
            'has_webp'      => $webp,
            'width'         => max($widths),
            'height'        => $height,
            'size_bytes'    => $bytes,
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'title'         => $meta['title'] ?? null,
            'alt_text'      => $meta['alt_text'] ?? null,
            'caption'       => $meta['caption'] ?? null,
            'uploaded_by'   => Auth::id(),
        ]);
    }

    /** A square author photo. */
    public static function save_author_photo(UploadedFile $file, string $alt): InsightImage
    {
        $manager = new ImageManager(new Driver());
        $name = self::new_name();
        $size = self::PHOTO_SIZE;
        $image = $manager->read($file->getRealPath())->cover($size, $size);
        $jpg = (string) $image->toJpeg(quality: 82, progressive: true, strip: true);
        Storage::disk('shared')->put('insights/' . $name . '-' . $size . '.jpg', $jpg);
        $webp = self::can_webp();
        if ($webp) {
            Storage::disk('shared')->put('insights/' . $name . '-' . $size . '.webp', (string) $image->toWebp(quality: 80, strip: true));
        }

        return InsightImage::create([
            'file_name' => $name, 'widths' => (string) $size, 'has_webp' => $webp, 'width' => $size, 'height' => $size,
            'size_bytes' => strlen($jpg), 'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'alt_text' => $alt, 'uploaded_by' => Auth::id(),
        ]);
    }

    /** Removes an image's files and row (only call when nothing uses it any more). */
    public static function delete(?InsightImage $image): void
    {
        if (!$image) {
            return;
        }
        foreach ($image->files() as $file) {
            if (preg_match('#^insights/ins_[a-z0-9_]+-\d+\.(jpg|webp)$#', $file)) {
                Storage::disk('shared')->delete($file);
            }
        }
        $image->delete();
    }

    /** Validation rules for an uploaded image field. */
    public static function rules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'mimes:' . self::MIMES, 'max:' . self::upload_limit_kb(), 'dimensions:min_width=400,min_height=225'];
    }

    public static function messages(string $field): array
    {
        $mb = round(self::upload_limit_kb() / 1024);
        return [
            $field . '.mimes'      => 'The image must be a JPG, PNG or WebP file.',
            $field . '.max'        => 'The image is too big. Keep it under ' . $mb . ' MB.',
            $field . '.dimensions' => 'The image is too small. Use one at least 400 px wide (best: 1600 × 900 or larger).',
            $field . '.uploaded'   => 'The image didn\'t upload. It may be bigger than the server allows (' . $mb . ' MB).',
        ];
    }

    /** The upload size this server accepts, in KB: our limit or PHP's, whichever is smaller. */
    public static function upload_limit_kb(): int
    {
        $to_kb = function ($value) {
            $value = trim((string) $value);
            $number = (float) $value;
            return match (strtolower(substr($value, -1))) {
                'g' => (int) ($number * 1024 * 1024),
                'm' => (int) ($number * 1024),
                'k' => (int) $number,
                default => (int) ($number / 1024),
            };
        };
        return min(array_filter([self::MAX_UPLOAD_KB, $to_kb(ini_get('upload_max_filesize')), $to_kb(ini_get('post_max_size'))]));
    }

    private static function new_name(): string
    {
        return 'ins_' . now()->format('Ymd_His') . '_' . Str::lower(Str::random(6));
    }

    private static function can_webp(): bool
    {
        return function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false);
    }
}
