<?php

namespace App\Http\Controllers;

use App\Helpers\InsightContent;
use App\Helpers\InsightImages;
use App\Helpers\InsightLinks;
use App\Models\InsightArticle;
use App\Models\InsightAuthor;
use App\Models\InsightImage;
use App\Models\InsightRevision;
use App\Models\InsightTopic;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * WWD Insights articles: list, write (TinyMCE), save drafts, publish now or at a set time, preview on the public
 * site, unpublish, archive, and restore an earlier version. Tables insight_* (shared DB, created by the directory
 * site's SQL file). An article is public at /insights/{slug} when it is scheduled/published and its time has passed.
 * Every action is recorded in insight_revisions (who, what, when).
 */
class InsightArticleController extends Controller
{
    public function insight_articles(Request $request)
    {
        try {
            $topics = InsightTopic::orderBy('sort_order')->get();
            $authors = InsightAuthor::orderBy('name')->get();
        } catch (\Throwable $e) {
            return view('insights.missing');
        }

        $query = InsightArticle::with(['topic', 'author'])->orderByDesc('updated_at');
        $status = (string) $request->query('status', '');
        if ($status === 'live') {
            $query->whereIn('status', ['scheduled', 'published'])->where('published_at', '<=', now());
        } elseif ($status === 'scheduled') {
            $query->whereIn('status', ['scheduled', 'published'])->where('published_at', '>', now());
        } elseif (array_key_exists($status, InsightArticle::STATUSES)) {
            $query->where('status', $status);
        }
        if ($topic = (int) $request->query('topic')) {
            $query->where('topic_id', $topic);
        }
        if ($author = (int) $request->query('author')) {
            $query->where('author_id', $author);
        }
        if (($q = trim((string) $request->query('q'))) !== '') {
            $query->where('title', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%');
        }
        $articles = $query->paginate(50)->withQueryString();

        $counts = InsightArticle::selectRaw("
            COUNT(*) as total,
            SUM(status IN ('scheduled','published') AND published_at <= ?) as live,
            SUM(status IN ('scheduled','published') AND published_at > ?) as scheduled,
            SUM(status = 'draft') as drafts", [now(), now()])->first();

        return view('insights.articles', compact('articles', 'topics', 'authors', 'counts'));
    }

    public function insight_article_create()
    {
        $article = new InsightArticle(['robots' => 'index', 'status' => 'draft']);
        $author = InsightAuthor::where('user_id', Auth::id())->where('is_active', 1)->first();
        if ($author) {
            $article->author_id = $author->author_id;
        }

        return view('insights.article_form', $this->form_data($article));
    }

    public function insight_article_store(Request $request)
    {
        $article = new InsightArticle(['status' => 'draft', 'robots' => 'index', 'created_by' => Auth::id()]);

        return $this->save($request, $article);
    }

    public function edit_insight_article($id)
    {
        $article = InsightArticle::with(['image', 'topic', 'author'])->findOrFail($this->decrypt_id($id));

        return view('insights.article_form', $this->form_data($article));
    }

    public function edit_insight_article_action(Request $request, $id)
    {
        $article = InsightArticle::with('image')->findOrFail($this->decrypt_id($id));

        return $this->save($request, $article);
    }

    /** Puts back the title and text of an earlier saved version (the status doesn't change). */
    public function insight_article_restore($id, $revision_id)
    {
        $article = InsightArticle::findOrFail($this->decrypt_id($id));
        $revision = InsightRevision::where('article_id', $article->article_id)->whereNotNull('body_html')
            ->findOrFail($this->decrypt_id($revision_id));
        $was_live = $article->is_live();
        $text = InsightContent::text($revision->body_html);

        DB::transaction(function () use ($article, $revision, $text) {
            $article->update([
                'title'           => $revision->title ?: $article->title,
                'body_html'       => $revision->body_html,
                'body_text'       => $text,
                'reading_minutes' => InsightContent::reading_minutes($text),
                'updated_by'      => Auth::id(),
            ]);
            $this->log($article, 'restored', 'From the version saved ' . $this->local($revision->created_at)->format('j M Y, H:i'), true);
        });
        if ($was_live) {
            InsightLinks::indexnow([$article->public_url()]);
        }

        return redirect()->route('edit_insight_article', encrypt($article->article_id))
            ->with('success', 'The version from ' . $this->local($revision->created_at)->format('j M Y, H:i') . ' is back.' . ($was_live ? ' The live article shows it now.' : ''));
    }

    /** Deletes an article that was never published (published ones are archived instead). */
    public function delete_insight_article($id)
    {
        $article = InsightArticle::with('image')->findOrFail($this->decrypt_id($id));
        if ($article->published_at) {
            return redirect()->back()->with('error', 'This article has been published, so it can\'t be deleted. Archive it instead.');
        }
        $image = $article->image;
        DB::transaction(function () use ($article) {
            DB::table('insight_article_tags')->where('article_id', $article->article_id)->delete();
            DB::table('insight_article_links')->where('article_id', $article->article_id)->delete();
            InsightRevision::where('article_id', $article->article_id)->delete();
            $article->delete();
        });
        if ($image && !$this->image_in_use($image->image_id)) {
            InsightImages::delete($image);
        }

        return redirect()->route('insight_articles')->with('success', 'Draft "' . $article->title . '" deleted.');
    }

    /** TinyMCE image upload: saves the image and returns its address for the editor. */
    public function insight_image_upload(Request $request)
    {
        $validator = validator($request->all(), ['file' => InsightImages::rules(true)], InsightImages::messages('file'));
        if ($validator->fails()) {
            return response()->json(['error' => ['message' => $validator->errors()->first('file')]], 422);
        }
        try {
            $image = InsightImages::save_article_image($request->file('file'));
        } catch (\Throwable $e) {
            return response()->json(['error' => ['message' => 'The server couldn\'t process this image. Save it as a JPG about 1600 px wide and try again.']], 422);
        }

        return response()->json(['location' => $image->url(960)]);
    }

    // ---------------------------------------------------------------------------------------------------------

    private function save(Request $request, InsightArticle $article)
    {
        $intent = (string) $request->input('intent', 'save');
        if (!in_array($intent, ['save', 'publish', 'unpublish', 'archive'], true)) {
            $intent = 'save';
        }
        $data = $this->validated($request, $article, $intent);
        $was_live = $article->exists && $article->is_live();
        $old_slug = $article->slug;
        $old_body = $article->body_html;
        $old_title = $article->title;
        $creating = !$article->exists;

        // Status and publish time
        $when = $data['_publish_at'];
        unset($data['_publish_at']);
        $action = null;
        if ($intent === 'publish') {
            $when = $when ?? ($was_live ? $article->published_at : now());
            $data['published_at'] = $when;
            $data['status'] = $when->gt(now()) ? 'scheduled' : 'published';
            $action = $data['status'];
        } elseif ($intent === 'unpublish') {
            $data['status'] = 'draft';
            $action = 'unpublished';
        } elseif ($intent === 'archive') {
            $data['status'] = 'archived';
            $action = 'archived';
        } elseif ($when && in_array($article->status, ['scheduled', 'published'], true)
            && (!$article->published_at || $article->published_at->format('Y-m-d H:i') !== $when->format('Y-m-d H:i'))) {
            // Saving a scheduled or live article with a new date moves it.
            $data['published_at'] = $when;
            $data['status'] = $when->gt(now()) ? 'scheduled' : 'published';
            $action = $data['status'];
        }

        // Images first (files can't be rolled back by a transaction, so do them before the row changes)
        $old_image = $article->image;
        try {
            if ($request->hasFile('image')) {
                $data['image_id'] = InsightImages::save_article_image($request->file('image'), [
                    'alt_text' => $data['_image_alt'], 'caption' => $data['_image_caption'],
                ])->image_id;
            } elseif ($request->boolean('remove_image')) {
                $data['image_id'] = null;
            } elseif ($old_image) {
                $old_image->update(['alt_text' => $data['_image_alt'], 'caption' => $data['_image_caption']]);
            }
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'The server couldn\'t process the featured image. Save it as a JPG about 1600 px wide (under 3 MB) and try again.');
        }
        unset($data['_image_alt'], $data['_image_caption']);

        DB::transaction(function () use ($article, $data, $creating, $old_slug, $old_body, $old_title, $action, $was_live) {
            $article->fill($data);
            $article->updated_by = Auth::id();
            $article->save();

            if (!$creating && $old_slug && $old_slug !== $article->slug && $article->published_at) {
                DB::table('insight_redirects')->updateOrInsert(['old_slug' => $old_slug], ['article_id' => $article->article_id, 'created_at' => now()]);
            }
            DB::table('insight_redirects')->where('old_slug', $article->slug)->delete();

            if ($creating) {
                $this->log($article, 'created', null, true);
            } elseif ($old_body !== $article->body_html || $old_title !== $article->title) {
                $this->log($article, 'saved', null, true);
            } elseif (!$action) {
                $this->log($article, 'saved', 'Details only (title and text unchanged)', false);
            }
            if ($action) {
                $note = in_array($action, ['published', 'scheduled'], true)
                    ? ($action === 'scheduled' ? 'Goes live ' : 'Live since ') . $this->local($article->published_at)->format('j M Y, H:i') . ' (' . $this->tz_label() . ')'
                    : null;
                $this->log($article, $action, $note, false);
            }
        });

        if ($old_image && $old_image->image_id !== $article->image_id && !$this->image_in_use($old_image->image_id)) {
            InsightImages::delete($old_image);
        }

        // Tell IndexNow when a public address appeared, changed or went away.
        $is_live = $article->is_live();
        if ($is_live || $was_live) {
            $urls = [$article->public_url(), \App\Helpers\InsightLinks::site_url('insights')];
            if ($old_slug && $old_slug !== $article->slug) {
                $urls[] = \App\Helpers\InsightLinks::site_url('insights/' . $old_slug);
            }
            InsightLinks::indexnow($urls);
        }

        $messages = [
            'publish'   => $article->status === 'scheduled'
                ? 'Scheduled. It goes live on ' . $this->local($article->published_at)->format('j M Y \a\t H:i') . ' (' . $this->tz_label() . ').'
                : ($was_live ? 'Updated. The live article shows the changes now.' : 'Published. It\'s live on the site now.'),
            'unpublish' => 'Unpublished. The article is a draft again and no longer on the site.',
            'archive'   => 'Archived. The article is no longer on the site.',
            'save'      => $is_live ? 'Saved. The live article shows the changes now.'
                : ($article->status === 'scheduled' ? 'Saved. It goes live on ' . $this->local($article->published_at)->format('j M Y \a\t H:i') . ' (' . $this->tz_label() . ').' : 'Saved.'),
        ];

        return redirect()->route('edit_insight_article', encrypt($article->article_id))->with('success', $messages[$intent]);
    }

    private function validated(Request $request, InsightArticle $article, string $intent): array
    {
        $request->merge(['slug' => Str::slug((string) $request->input('slug')) ?: null]);
        $request->validate([
            'title'           => 'required|string|max:200',
            'slug'            => ['nullable', 'string', 'max:160', Rule::notIn(InsightArticle::RESERVED_SLUGS),
                                  Rule::unique('insight_articles', 'slug')->ignore($article->article_id, 'article_id')],
            'excerpt'         => 'nullable|string|max:320',
            'body_html'       => 'nullable|string|max:1000000',
            'topic_id'        => 'nullable|integer|exists:insight_topics,topic_id',
            'author_id'       => 'nullable|integer|exists:insight_authors,author_id',
            'image'           => InsightImages::rules(),
            'image_alt'       => 'nullable|string|max:200',
            'image_caption'   => 'nullable|string|max:300',
            'is_featured'     => 'nullable|in:1',
            'featured_order'  => 'nullable|integer|min:0|max:999',
            'seo_title'       => 'nullable|string|max:70',
            'seo_description' => 'nullable|string|max:170',
            'canonical_url'   => 'nullable|url:http,https|max:500',
            'og_title'        => 'nullable|string|max:120',
            'og_description'  => 'nullable|string|max:200',
            'robots'          => 'required|in:index,noindex',
            'publish_at'      => 'nullable|date_format:Y-m-d\TH:i',
            'content_updated' => 'nullable|in:1',
        ], array_merge([
            'title.required'          => 'Give the article a title.',
            'slug.not_in'             => 'This web address is used by an Insights page. Choose another.',
            'slug.unique'             => 'Another article already uses this web address.',
            'canonical_url.url'       => 'Enter a full web address starting with https://',
            'publish_at.date_format'  => 'Choose a date and time.',
        ], InsightImages::messages('image')));

        $body = InsightContent::clean($request->input('body_html'), \App\Helpers\InsightLinks::upload_url(''));
        $text = InsightContent::text($body);
        $tz = config('insights.admin_timezone', 'UTC');
        $publish_at = $request->filled('publish_at') ? Carbon::createFromFormat('Y-m-d\TH:i', $request->input('publish_at'), $tz)->utc() : null;

        if ($intent === 'publish') {
            $missing = [];
            if (!$request->filled('topic_id')) {
                $missing['topic_id'] = 'Choose a topic before publishing.';
            }
            if (!$request->filled('author_id')) {
                $missing['author_id'] = 'Choose the author before publishing.';
            }
            if (trim((string) $request->input('excerpt')) === '') {
                $missing['excerpt'] = 'Write the short introduction before publishing. It shows under the title and on cards.';
            }
            if (($text === '' ? 0 : count(preg_split('/\s+/u', $text))) < 50) {
                $missing['body_html'] = 'The article needs more text (at least 50 words) before it can be published.';
            }
            if ($missing) {
                throw ValidationException::withMessages($missing);
            }
        }

        $slug = $request->input('slug') ?: $this->unique_slug($request->input('title'), $article->article_id);
        $clean = fn ($field) => trim((string) $request->input($field)) ?: null;
        $data = [
            'title'           => trim($request->input('title')),
            'slug'            => $slug,
            'excerpt'         => $clean('excerpt'),
            'body_html'       => $body,
            'body_text'       => $text,
            'reading_minutes' => InsightContent::reading_minutes($text),
            'topic_id'        => $request->input('topic_id') ?: null,
            'author_id'       => $request->input('author_id') ?: null,
            'is_featured'     => $request->boolean('is_featured'),
            'featured_order'  => (int) $request->input('featured_order', 0),
            'seo_title'       => $clean('seo_title'),
            'seo_description' => $clean('seo_description'),
            'canonical_url'   => $clean('canonical_url'),
            'og_title'        => $clean('og_title'),
            'og_description'  => $clean('og_description'),
            'robots'          => $request->input('robots'),
            '_publish_at'     => $publish_at,
            '_image_alt'      => $clean('image_alt'),
            '_image_caption'  => $clean('image_caption'),
        ];
        if ($request->boolean('content_updated') && $article->published_at) {
            $data['content_updated_at'] = now();
        }

        return $data;
    }

    private function unique_slug(string $title, $ignore_id): string
    {
        $base = Str::limit(Str::slug($title), 150, '') ?: 'article';
        $base = rtrim($base, '-');
        if (in_array($base, InsightArticle::RESERVED_SLUGS, true)) {
            $base .= '-guide';
        }
        $slug = $base;
        for ($i = 2; InsightArticle::where('slug', $slug)->where('article_id', '!=', (int) $ignore_id)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    private function form_data(InsightArticle $article): array
    {
        $topics = InsightTopic::orderBy('sort_order')->orderBy('name')->get();
        $authors = InsightAuthor::orderBy('name')->get();
        $revisions = $article->exists ? $article->revisions()->with('user')->limit(30)->get() : collect();
        $preview_url = $article->exists ? InsightLinks::preview_url($article) : null;
        $tz_label = $this->tz_label();
        $publish_local = $article->published_at ? $this->local($article->published_at)->format('Y-m-d\TH:i') : '';
        $upload_limit = InsightImages::upload_limit_kb();
        $checklist = $article->exists ? $this->checklist($article) : [];

        return compact('article', 'topics', 'authors', 'revisions', 'preview_url', 'tz_label', 'publish_local', 'upload_limit', 'checklist');
    }

    /** Things worth fixing before (or after) publishing. Warnings, not blocks. */
    private function checklist(InsightArticle $article): array
    {
        $items = [];
        if (!$article->image_id) {
            $items[] = 'No featured image: the site shows a drawn cover in the topic\'s colours instead.';
        } elseif (!optional($article->image)->alt_text) {
            $items[] = 'The featured image has no description (alt text) for screen readers and search engines.';
        }
        $description = $article->seo_description ?: $article->excerpt;
        if (mb_strlen((string) $description) < 70) {
            $items[] = 'The search description is short. Aim for 120–160 characters (SEO panel, or the short introduction).';
        }
        if (!preg_match('#<a\s[^>]*href="https?://#i', (string) $article->body_html)) {
            $items[] = 'No links in the text. Link the sources for any facts or figures.';
        }
        if (substr_count(strtolower((string) $article->body_html), '<h2') < 2) {
            $items[] = 'Fewer than two section headings (Heading 2). Headings build the "In this guide" list and help readers scan.';
        }
        return $items;
    }

    private function log(InsightArticle $article, string $action, ?string $note, bool $with_text): void
    {
        InsightRevision::create([
            'article_id' => $article->article_id,
            'user_id'    => Auth::id(),
            'action'     => $action,
            'note'       => $note,
            'title'      => $article->title,
            'body_html'  => $with_text ? $article->body_html : null,
        ]);
    }

    private function image_in_use(int $image_id): bool
    {
        return InsightArticle::where('image_id', $image_id)->orWhere('og_image_id', $image_id)->exists()
            || InsightAuthor::where('photo_id', $image_id)->exists();
    }

    private function local($date): Carbon
    {
        return Carbon::parse($date)->setTimezone(config('insights.admin_timezone', 'UTC'));
    }

    private function tz_label(): string
    {
        $tz = config('insights.admin_timezone', 'UTC');
        return $tz === 'Asia/Kolkata' ? 'India time' : $tz;
    }

    private function decrypt_id($id)
    {
        try {
            return decrypt($id);
        } catch (DecryptException $e) {
            abort(404);
        }
    }
}
