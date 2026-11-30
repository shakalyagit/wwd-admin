<?php

namespace App\Helpers;

use App\Models\InsightArticle;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Links from WWD Admin to the public Listing site for WWD Insights:
 * - preview links: signed with INSIGHTS_PREVIEW_KEY (the same value in both apps' .env), valid for an hour;
 * - IndexNow: tells Bing (and the search engines that share IndexNow) that an article address changed, so it is
 *   crawled within hours. Needs INDEXNOW_KEY in both .env files; the Listing site serves the key file.
 */
class InsightLinks
{
    public const PREVIEW_MINUTES = 60;

    public static function preview_ready(): bool
    {
        return trim((string) config('services.wwd.insights_preview_key')) !== '';
    }

    /** A link that shows the article on the public site whatever its status, for an hour. Null without a key. */
    public static function preview_url(InsightArticle $article): ?string
    {
        $key = trim((string) config('services.wwd.insights_preview_key'));
        if ($key === '') {
            return null;
        }
        $expires = now()->addMinutes(self::PREVIEW_MINUTES)->timestamp;
        $signature = hash_hmac('sha256', $article->article_id . '|' . $expires, $key);

        return insight_site_url('insights/preview/' . $article->article_id) . '?expires=' . $expires . '&signature=' . $signature;
    }

    /** Sends the addresses to IndexNow after the response, so saving never waits for it. Skipped on local sites. */
    public static function indexnow(array $urls): void
    {
        $key = trim((string) config('services.wwd.indexnow_key'));
        $site = rtrim((string) config('services.wwd.site_url'), '/');
        $host = (string) parse_url($site, PHP_URL_HOST);
        $urls = array_values(array_unique(array_filter($urls)));
        if ($key === '' || $urls === [] || $host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test')) {
            return;
        }

        app()->terminating(function () use ($key, $site, $host, $urls) {
            try {
                $response = Http::timeout(8)->acceptJson()->post('https://api.indexnow.org/indexnow', [
                    'host'        => $host,
                    'key'         => $key,
                    'keyLocation' => $site . '/' . $key . '.txt',
                    'urlList'     => $urls,
                ]);
                if (!in_array($response->status(), [200, 202], true)) {
                    Log::warning('IndexNow answered ' . $response->status() . ' for ' . implode(', ', $urls));
                }
            } catch (\Throwable $e) {
                Log::warning('IndexNow failed: ' . $e->getMessage());
            }
        });
    }
}
