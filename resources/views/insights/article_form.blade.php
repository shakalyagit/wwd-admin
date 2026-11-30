@extends('layouts.main')
@section('content')
@php
    $is_new = !$article->exists;
    $state = $is_new ? 'draft' : $article->public_state();
    $action = $is_new ? route('insight_article_store') : route('edit_insight_article_action', encrypt($article->article_id));
    $image = $article->image;
    $limit_mb = max(1, round($upload_limit / 1024));
    $site_base = rtrim(\App\Helpers\InsightLinks::site_url('insights'), '/') . '/';
    $tz = config('insights.admin_timezone', 'UTC');
@endphp
<div class="content-header">
    <div>
        <div class="page-breadcrumb">
            <a href="{{ route('insight_articles') }}"><i class="bi bi-arrow-left"></i> Insights articles</a>
        </div>
        <h5>{{ $is_new ? 'New article' : $article->title }} @unless ($is_new) {!! \App\Helpers\InsightLinks::status_badge($state) !!} @endunless</h5>
        <p class="page-subtitle">
            @if ($is_new)
                Write and save as a draft. Publish now, or pick a date and time to publish it later.
            @elseif ($state === 'live')
                Live on the site since {{ $article->published_at->copy()->setTimezone($tz)->format('j M Y, H:i') }} ({{ $tz_label }}). Saving updates the live article straight away.
            @elseif ($state === 'scheduled')
                Goes live on {{ $article->published_at->copy()->setTimezone($tz)->format('j M Y \a\t H:i') }} ({{ $tz_label }}).
            @elseif ($state === 'archived')
                Archived: not on the site. Publish it again to bring it back.
            @else
                Draft: only you can see it. Use Preview to see it on the site before publishing.
            @endif
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if (!$is_new && $state === 'live')
            <a class="btn btn-light" href="{{ $article->public_url() }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View on site</a>
        @endif
        @if (!$is_new)
            @if ($preview_url)
                <a class="btn btn-light" href="{{ $preview_url }}" target="_blank" rel="noopener" title="Shows the last saved version, whatever its status. The link works for an hour."><i class="bi bi-eye"></i> Preview</a>
            @else
                <span class="btn btn-light disabled" title="Add INSIGHTS_PREVIEW_KEY to both .env files to turn on previews"><i class="bi bi-eye-slash"></i> Preview off</span>
            @endif
        @endif
    </div>
</div>
<x-flash />
@if ($errors->any())
    <div class="alert alert-danger">Please fix the {{ Str::plural('field', $errors->count()) }} marked below.</div>
@endif

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate id="articleForm">
    @csrf
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="title">Title</label>
                        <input type="text" name="title" id="title" class="form-control form-control-lg insight-title @error('title') is-invalid @enderror"
                            value="{{ old('title', $article->title) }}" maxlength="200" placeholder="e.g. How to choose an SEO agency: 9 questions to ask before you sign" data-count>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="slug">Web address</label>
                        <div class="input-group">
                            <span class="input-group-text font-monospace fs-10">{{ $site_base }}</span>
                            <input type="text" name="slug" id="slug" class="form-control font-monospace @error('slug') is-invalid @enderror"
                                value="{{ old('slug', $article->slug) }}" maxlength="160" placeholder="made from the title" data-auto="{{ $is_new ? '1' : '' }}">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">
                            Lowercase words with hyphens. @if (!$is_new && $article->published_at) If you change it, the old address keeps working and redirects to the new one. @endif
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="excerpt">Short introduction</label>
                        <textarea name="excerpt" id="excerpt" rows="2" class="form-control @error('excerpt') is-invalid @enderror" maxlength="320"
                            placeholder="One or two sentences under the title and on article cards. Also used as the search description if the SEO one is empty." data-count>{{ old('excerpt', $article->excerpt) }}</textarea>
                        @error('excerpt')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="body_html">Article</label>
                        @error('body_html')<div class="alert alert-danger py-2 mb-2">{{ $message }}</div>@enderror
                        <textarea name="body_html" id="body_html" rows="24" class="form-control">{{ old('body_html', $article->body_html) }}</textarea>
                        <div class="form-text">
                            Headings: use Heading 2 for sections (they build the "In this guide" list) and Heading 3 inside them; the title is the page's only Heading 1.
                            Images: upload them here (JPG, PNG or WebP); add a description for each. Link the sources for facts and figures.
                            "Important box" highlights a key point, FAQ adds a question that opens and closes, and the video button adds a YouTube video that loads only when played.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5>Search and sharing (SEO)</h5></div>
                <div class="card-body">
                    <div class="insight-serp mb-3" aria-label="How it may look in Google">
                        <span class="insight-serp-url" id="serpUrl">{{ $site_base }}{{ old('slug', $article->slug) }}</span>
                        <span class="insight-serp-title" id="serpTitle"></span>
                        <span class="insight-serp-desc" id="serpDesc"></span>
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="seo_title">Search title <span class="text-600">(optional; empty = the article title)</span></label>
                            <input type="text" name="seo_title" id="seo_title" class="form-control @error('seo_title') is-invalid @enderror" value="{{ old('seo_title', $article->seo_title) }}" maxlength="70" data-count>
                            @error('seo_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="seo_description">Search description <span class="text-600">(optional; empty = the short introduction)</span></label>
                            <textarea name="seo_description" id="seo_description" rows="2" class="form-control @error('seo_description') is-invalid @enderror" maxlength="170" data-count>{{ old('seo_description', $article->seo_description) }}</textarea>
                            @error('seo_description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">120–160 characters works best. Make it different for every article.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="og_title">Title when shared <span class="text-600">(optional)</span></label>
                            <input type="text" name="og_title" id="og_title" class="form-control @error('og_title') is-invalid @enderror" value="{{ old('og_title', $article->og_title) }}" maxlength="120">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="og_description">Description when shared <span class="text-600">(optional)</span></label>
                            <input type="text" name="og_description" id="og_description" class="form-control @error('og_description') is-invalid @enderror" value="{{ old('og_description', $article->og_description) }}" maxlength="200">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="canonical_url">Canonical address <span class="text-600">(optional; only if the original is elsewhere)</span></label>
                            <input type="url" name="canonical_url" id="canonical_url" class="form-control @error('canonical_url') is-invalid @enderror" value="{{ old('canonical_url', $article->canonical_url) }}" maxlength="500" placeholder="Empty = this article's own address">
                            @error('canonical_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="robots">Search engines</label>
                            <select name="robots" id="robots" class="form-select">
                                <option value="index" @selected(old('robots', $article->robots ?: 'index') === 'index')>Show in search results</option>
                                <option value="noindex" @selected(old('robots', $article->robots) === 'noindex')>Keep out of search results</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-3 insight-publish">
                <div class="card-header"><h5>Publish</h5></div>
                <div class="card-body">
                    <label class="form-label" for="publish_at">Publish date and time <span class="text-600">({{ $tz_label }})</span></label>
                    <input type="datetime-local" name="publish_at" id="publish_at" class="form-control @error('publish_at') is-invalid @enderror"
                        value="{{ old('publish_at', in_array($state, ['live', 'scheduled'], true) ? $publish_local : '') }}">
                    @error('publish_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Empty = now. A later date schedules it: it goes live by itself at that time.</div>

                    @if ($state === 'live')
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" name="content_updated" id="content_updated" value="1" @checked(old('content_updated'))>
                            <label class="form-check-label" for="content_updated">This is a real content update: show "Updated" with today's date</label>
                        </div>
                        @if ($article->content_updated_at)
                            <div class="form-text">Shown as updated on {{ $article->content_updated_at->copy()->setTimezone($tz)->format('j M Y') }}.</div>
                        @endif
                    @endif

                    <div class="insight-actions mt-3">
                        @if ($is_new || in_array($state, ['draft', 'archived', 'pending_review', 'approved', 'rejected'], true))
                            <button type="submit" name="intent" value="publish" class="btn btn-primary" id="publishBtn" data-now="Publish" data-later="Schedule"><i class="bi bi-send"></i> <span>Publish</span></button>
                            <button type="submit" name="intent" value="save" class="btn btn-outline-secondary"><i class="bi bi-save"></i> Save draft</button>
                        @elseif ($state === 'scheduled')
                            <button type="submit" name="intent" value="save" class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                            <button type="submit" name="intent" value="unpublish" class="btn btn-outline-secondary" formnovalidate><i class="bi bi-arrow-counterclockwise"></i> Back to draft</button>
                        @else
                            <button type="submit" name="intent" value="save" class="btn btn-primary"><i class="bi bi-save"></i> Update</button>
                            <button type="submit" name="intent" value="unpublish" class="btn btn-outline-secondary" onclick="return confirm('Take this article off the site and make it a draft again?');"><i class="bi bi-eye-slash"></i> Unpublish</button>
                            <button type="submit" name="intent" value="archive" class="btn btn-outline-secondary" onclick="return confirm('Archive this article? It goes off the site; you can publish it again later.');"><i class="bi bi-archive"></i> Archive</button>
                        @endif
                    </div>
                    @if (!$is_new && $state === 'draft' && !$article->published_at)
                        <button type="submit" form="deleteForm" class="btn btn-link text-danger px-0 mt-2"><i class="bi bi-trash"></i> Delete draft</button>
                    @endif
                </div>
            </div>

            @if ($checklist)
                <div class="card mb-3 insight-checklist">
                    <div class="card-header"><h5>Before publishing</h5></div>
                    <ul class="card-body mb-0">
                        @foreach ($checklist as $item)
                            <li><i class="bi bi-exclamation-circle"></i> {{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card mb-3">
                <div class="card-header"><h5>Topic and author</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="topic_id">Topic</label>
                        <select name="topic_id" id="topic_id" class="form-select @error('topic_id') is-invalid @enderror">
                            <option value="">Choose…</option>
                            @foreach ($topics as $topic)
                                <option value="{{ $topic->topic_id }}" @selected((int) old('topic_id', $article->topic_id) === $topic->topic_id)>{{ $topic->name }}{{ $topic->is_active ? '' : ' (off)' }}</option>
                            @endforeach
                        </select>
                        @error('topic_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="author_id">Author</label>
                        <select name="author_id" id="author_id" class="form-select @error('author_id') is-invalid @enderror">
                            <option value="">Choose…</option>
                            @foreach ($authors as $author)
                                <option value="{{ $author->author_id }}" @selected((int) old('author_id', $article->author_id) === $author->author_id)>{{ $author->name }}{{ $author->is_active ? '' : ' (off)' }}</option>
                            @endforeach
                        </select>
                        @error('author_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($authors->isEmpty())
                            <div class="form-text"><a href="{{ route('insight_author_create') }}">Add an author</a> first: articles are published under a real person's name.</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5>Featured image</h5></div>
                <div class="card-body">
                    <div class="insight-image-preview mb-2" id="imagePreview">
                        <img src="{{ $image ? $image->url(960) : '' }}" alt="" @if (!$image) hidden @endif>
                        <span @if ($image) hidden @endif>No image: the site shows a drawn cover in the topic's colours.</span>
                    </div>
                    <input type="file" name="image" id="image" class="form-control @error('image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                    @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">JPG, PNG or WebP, landscape, best 1600 × 900 px or larger, up to {{ $limit_mb }} MB. Use photos you own or have permission to use.</div>
                    @if ($image)
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1">
                            <label class="form-check-label" for="remove_image">Remove the image</label>
                        </div>
                    @endif
                    <div class="mt-3">
                        <label class="form-label" for="image_alt">Image description (alt text)</label>
                        <input type="text" name="image_alt" id="image_alt" class="form-control" value="{{ old('image_alt', optional($image)->alt_text) }}" maxlength="200" placeholder="What the image shows, for screen readers">
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="image_caption">Caption and credit <span class="text-600">(optional)</span></label>
                        <input type="text" name="image_caption" id="image_caption" class="form-control" value="{{ old('image_caption', optional($image)->caption) }}" maxlength="300" placeholder="e.g. Photo: Sunrise Bakery, Kolkata">
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5>Insights home page</h5></div>
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_featured" id="is_featured" value="1" @checked(session()->hasOldInput() ? old('is_featured') === '1' : $article->is_featured)>
                        <label class="form-check-label" for="is_featured">Featured: show it at the top of the Insights home</label>
                    </div>
                    <div class="mt-2">
                        <label class="form-label" for="featured_order">Order among featured</label>
                        <input type="number" name="featured_order" id="featured_order" class="form-control w-50" value="{{ old('featured_order', $article->featured_order ?? 0) }}" min="0" max="999">
                        <div class="form-text">Lowest first. The first featured article is the big one.</div>
                    </div>
                </div>
            </div>

            @if ($revisions->isNotEmpty())
                <div class="card mb-3">
                    <div class="card-header"><h5>History</h5></div>
                    <ul class="list-unstyled card-body mb-0 insight-history">
                        @foreach ($revisions as $revision)
                            <li>
                                <div>
                                    <b>{{ \App\Models\InsightRevision::ACTIONS[$revision->action] ?? ucfirst($revision->action) }}</b>
                                    <small>{{ $revision->created_at->copy()->setTimezone($tz)->format('j M Y, H:i') }} · {{ $revision->user ? trim($revision->user->first_name . ' ' . $revision->user->last_name) : 'Admin' }}</small>
                                    @if ($revision->note)<small class="d-block">{{ $revision->note }}</small>@endif
                                </div>
                                @if ($revision->body_html !== null && !$loop->first)
                                    <button type="submit" form="restore{{ $revision->revision_id }}" class="btn btn-light btn-sm" title="Put back the title and text saved at this time">Restore</button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</form>

@unless ($is_new)
    <form id="deleteForm" action="{{ route('delete_insight_article', encrypt($article->article_id)) }}" method="POST" onsubmit="return confirm('Delete this draft? This can\'t be undone.');">@csrf</form>
    @foreach ($revisions as $revision)
        @if ($revision->body_html !== null && !$loop->first)
            <form id="restore{{ $revision->revision_id }}" action="{{ route('insight_article_restore', [encrypt($article->article_id), encrypt($revision->revision_id)]) }}" method="POST"
                onsubmit="return confirm('Put back the title and text saved on {{ $revision->created_at->copy()->setTimezone($tz)->format('j M Y, H:i') }}? The current text stays in the history.');">@csrf</form>
        @endif
    @endforeach
@endunless
@endsection

@push('vendor_scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js" referrerpolicy="origin"></script>
@endpush

@section('scripts')
<script>
(function () {
    var form = document.getElementById('articleForm');
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var dirty = false;

    function youtube_id(url) {
        var m = String(url || '').trim().match(/^https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})(?:[?&#\/].*)?$/);
        return m ? m[1] : null;
    }
    function escape_html(s) {
        return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
    }

    tinymce.init({
        selector: '#body_html',
        height: 680,
        menubar: false,
        branding: false,
        promotion: false,
        plugins: 'link lists table image accordion wordcount autolink',
        toolbar: 'undo redo | blocks | bold italic | bullist numlist | link image table | blockquote callout accordion video | removeformat',
        block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
        formats: { callout: { block: 'div', classes: 'callout', wrapper: true } },
        image_caption: true,
        image_title: false,
        image_dimensions: false,
        image_description: true,
        image_advtab: false,
        automatic_uploads: true,
        paste_data_images: false,
        images_file_types: 'jpg,jpeg,png,webp',
        object_resizing: false,
        table_default_attributes: {},
        table_default_styles: {},
        table_appearance_options: false,
        table_advtab: false,
        table_cell_advtab: false,
        table_row_advtab: false,
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        link_default_protocol: 'https',
        link_title: false,
        link_target_list: [{ title: 'Same tab', value: '' }, { title: 'New tab', value: '_blank' }],
        invalid_styles: 'color background-color font-size font-family',
        content_style: 'body{font:16px/1.65 -apple-system,"Segoe UI",Inter,Arial,sans-serif;color:#1e293b;max-width:720px;margin:16px auto;padding:0 12px}'
            + 'h2{font-size:24px;margin:28px 0 8px}h3{font-size:19px;margin:22px 0 6px}h4{font-size:16px}'
            + 'img{max-width:100%;height:auto}figure.image{margin:20px 0;display:block}figure.image figcaption{font-size:13px;color:#64748b}'
            + '.callout{background:#eff6ff;border:1px solid #d5e2fb;border-radius:10px;padding:10px 16px;margin:16px 0}.callout::before{content:"Important";display:block;font-weight:700;font-size:13px;color:#1d4ed8}'
            + '.video-embed{background:#0f172a;border-radius:10px;padding:28px 16px;text-align:center}.video-embed a{color:#fff;font-weight:600}.video-embed::before{content:"▶ YouTube video";display:block;color:#94a3b8;font-size:12px}'
            + 'blockquote{border-left:3px solid #dd3f3b;margin:16px 0;padding:2px 0 2px 16px;font-style:italic}table{border-collapse:collapse;width:100%}td,th{border:1px solid #e3e6eb;padding:6px 8px}'
            + 'details{border:1px solid #e3e6eb;border-radius:8px;padding:6px 12px;margin:10px 0}summary{font-weight:700}',
        images_upload_handler: function (blob_info, progress) {
            return new Promise(function (resolve, reject) {
                var data = new FormData();
                data.append('file', blob_info.blob(), blob_info.filename());
                fetch(@json(route('insight_image_upload')), { method: 'POST', body: data, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); })
                    .then(function (res) {
                        if (res.ok && res.json.location) { resolve(res.json.location); }
                        else { reject({ message: (res.json.error && res.json.error.message) || 'The image didn\'t upload.', remove: true }); }
                    })
                    .catch(function () { reject({ message: 'The image didn\'t upload. Check the connection and try again.', remove: true }); });
            });
        },
        setup: function (editor) {
            editor.ui.registry.addToggleButton('callout', {
                text: 'Important box',
                tooltip: 'Highlight a key point in a box',
                onAction: function () { editor.execCommand('mceToggleFormat', false, 'callout'); },
                onSetup: function (api) {
                    var off = editor.formatter.formatChanged('callout', function (state) { api.setActive(state); });
                    return function () { off.unbind(); };
                }
            });
            editor.ui.registry.addButton('video', {
                icon: 'embed',
                tooltip: 'YouTube video',
                onAction: function () {
                    editor.windowManager.open({
                        title: 'YouTube video',
                        body: { type: 'panel', items: [
                            { type: 'input', name: 'url', label: 'YouTube address', placeholder: 'https://www.youtube.com/watch?v=…' },
                            { type: 'input', name: 'title', label: 'Video title (shown on the play button)' }
                        ] },
                        buttons: [{ type: 'cancel', text: 'Cancel' }, { type: 'submit', text: 'Add video', primary: true }],
                        onSubmit: function (api) {
                            var data = api.getData();
                            var id = youtube_id(data.url);
                            if (!id) {
                                editor.notificationManager.open({ text: 'That isn\'t a YouTube video address.', type: 'error', timeout: 4000 });
                                return;
                            }
                            editor.insertContent('<p class="video-embed"><a href="https://www.youtube.com/watch?v=' + id + '">' + escape_html(data.title || 'Watch the video') + '</a></p><p></p>');
                            api.close();
                        }
                    });
                }
            });
            editor.on('change input undo redo', function () { dirty = true; });
        }
    });

    // Web address from the title, until it's edited by hand (new articles only)
    var title = document.getElementById('title');
    var slug = document.getElementById('slug');
    function slugify(s) {
        return s.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 150).replace(/-+$/, '');
    }
    title.addEventListener('input', function () {
        if (slug.dataset.auto === '1') { slug.value = slugify(title.value); }
        update_serp();
    });
    slug.addEventListener('input', function () { slug.dataset.auto = ''; update_serp(); });

    // Character counters
    document.querySelectorAll('[data-count]').forEach(function (field) {
        var counter = document.createElement('div');
        counter.className = 'form-text text-end insight-counter';
        field.closest('.mb-3, .col-12, div').appendChild(counter);
        function show() {
            var max = parseInt(field.getAttribute('maxlength'), 10);
            counter.textContent = field.value.length + ' / ' + max;
            counter.classList.toggle('text-warning', field.value.length > max * 0.9);
        }
        field.addEventListener('input', show);
        show();
    });

    // Google-style preview
    function update_serp() {
        var t = document.getElementById('seo_title').value.trim() || title.value.trim() || 'Article title';
        var d = document.getElementById('seo_description').value.trim() || document.getElementById('excerpt').value.trim() || 'The short introduction shows here.';
        document.getElementById('serpTitle').textContent = t + ' | WWD Insights';
        document.getElementById('serpDesc').textContent = d.length > 160 ? d.slice(0, 157) + '…' : d;
        document.getElementById('serpUrl').textContent = @json($site_base) + (slug.value || slugify(title.value));
    }
    ['seo_title', 'seo_description', 'excerpt'].forEach(function (id) { document.getElementById(id).addEventListener('input', update_serp); });
    update_serp();

    // Publish or Schedule, depending on the date
    var publish_at = document.getElementById('publish_at');
    var publish_btn = document.getElementById('publishBtn');
    function update_publish() {
        if (!publish_btn) { return; }
        var later = publish_at.value && new Date(publish_at.value) > new Date();
        publish_btn.querySelector('span').textContent = later ? publish_btn.dataset.later : publish_btn.dataset.now;
    }
    publish_at.addEventListener('input', update_publish);
    update_publish();

    // Featured image preview
    document.getElementById('image').addEventListener('change', function () {
        var file = this.files && this.files[0];
        var box = document.getElementById('imagePreview');
        if (!file) { return; }
        var img = box.querySelector('img');
        img.src = URL.createObjectURL(file);
        img.hidden = false;
        box.querySelector('span').hidden = true;
    });

    // Warn before leaving with unsaved changes
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; if (window.tinymce) { tinymce.triggerSave(); } });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
@endsection
