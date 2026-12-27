<?php

namespace App\Helpers;

use DOMDocument;
use DOMElement;
use DOMXPath;
use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * WWD Insights article HTML: the allow-list cleaner (HTMLPurifier), plain text and reading time.
 * The directory site has a copy of clean() (App\Helpers\InsightContent there) and cleans again before showing an
 * article: keep ALLOWED, CLASSES and the image rule the same in both projects.
 *
 * Kept: paragraphs, H2–H4 (the title is the page's only H1, so an H1 becomes H2), bold, italic, lists, links,
 * images from the WWD Insights upload folder (with captions), tables, quotes, the "Important" box (div.callout),
 * FAQ blocks (details/summary) and YouTube links marked as videos (p.video-embed). Everything else is removed:
 * scripts, styles, event attributes, iframes, forms, images from other sites.
 */
class InsightContent
{
    public const ALLOWED = 'p[class],br,h2,h3,h4,strong,b,em,i,u,s,sub,sup,code,ul,ol[start],li,a[href|title|target|rel],'
        . 'img[src|alt|width|height|title],figure[class],figcaption,table,caption,thead,tbody,tfoot,tr,th[colspan|rowspan|scope],'
        . 'td[colspan|rowspan],blockquote,cite,hr,div[class],details[open],summary';
    public const CLASSES = ['callout', 'image', 'video-embed', 'faq'];
    public const WORDS_PER_MINUTE = 220;

    private static ?HTMLPurifier $purifier = null;

    /** Clean HTML from the editor. $image_base: the only address images may come from (the insights upload folder). */
    public static function clean(?string $html, string $image_base): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $html = preg_replace('#<(/?)h1\b#i', '<$1h2', $html);
        $html = self::purifier()->purify($html);

        return trim(self::tidy($html, $image_base));
    }

    /** The article as plain text (for reading time, search and the description fallback). */
    public static function text(?string $html): string
    {
        $html = preg_replace('#<(br|/p|/h[1-6]|/li|/td|/th|/div|/figcaption|/summary|/blockquote)\b[^>]*>#i', '$0 ', (string) $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    public static function reading_minutes(string $text): int
    {
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text));
        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /** The 11-character YouTube video id from a YouTube address, or null. */
    public static function youtube_id(?string $url): ?string
    {
        $url = trim((string) $url);
        if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier) {
            return self::$purifier;
        }
        // Production has no Composer: if vendor/composer doesn't know HTMLPurifier, load the uploaded copy directly
        if (!class_exists(HTMLPurifier::class)) {
            require_once base_path('vendor/ezyang/htmlpurifier/library/HTMLPurifier.auto.php');
        }
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.DefinitionID', 'wwd-insights');
        $config->set('HTML.DefinitionRev', 1);
        $config->set('HTML.Allowed', self::ALLOWED);
        $config->set('Attr.AllowedClasses', self::CLASSES);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow', 'sponsored', 'ugc']);
        $config->set('HTML.TargetNoopener', true);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        $config->set('AutoFormat.RemoveEmpty', true);
        $config->set('AutoFormat.RemoveEmpty.RemoveNbsp', true);
        if ($def = $config->maybeGetRawHTMLDefinition()) {
            // HTML5 elements HTMLPurifier doesn't know: image captions and FAQ blocks.
            $def->addElement('figure', 'Block', 'Flow', 'Common');
            $def->addElement('figcaption', 'Block', 'Flow', 'Common');
            $def->addElement('details', 'Block', 'Flow', 'Common', ['open' => 'Bool#open']);
            $def->addElement('summary', 'Block', 'Inline', 'Common');
        }

        return self::$purifier = new HTMLPurifier($config);
    }

    /** Rules HTMLPurifier can't express: images only from our folder, real YouTube links only for videos. */
    private static function tidy(string $html, string $image_base): string
    {
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="wwd-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($doc);
        $base = rtrim($image_base, '/') . '/';

        foreach (iterator_to_array($xpath->query('//img')) as $img) {
            /** @var DOMElement $img */
            if (!str_starts_with($img->getAttribute('src'), $base)) {
                $figure = $img->parentNode instanceof DOMElement && $img->parentNode->nodeName === 'figure' ? $img->parentNode : null;
                ($figure ?? $img)->parentNode?->removeChild($figure ?? $img);
            }
        }
        foreach (iterator_to_array($xpath->query('//p[contains(concat(" ", normalize-space(@class), " "), " video-embed ")]')) as $p) {
            /** @var DOMElement $p */
            $link = $xpath->query('.//a', $p)->item(0);
            if (!$link instanceof DOMElement || !self::youtube_id($link->getAttribute('href'))) {
                $p->removeAttribute('class');
            }
        }
        // Paragraphs left empty by the removals above.
        foreach (iterator_to_array($xpath->query('//p[not(*) and normalize-space(.) = ""]')) as $p) {
            $p->parentNode?->removeChild($p);
        }

        $root = $doc->getElementById('wwd-root') ?? $xpath->query('//div[@id="wwd-root"]')->item(0);
        $out = '';
        foreach ($root ? $root->childNodes : [] as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }
}
