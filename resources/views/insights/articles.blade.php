@extends('layouts.main')
@section('content')
@php
    $tz = config('insights.admin_timezone', 'UTC');
    $filters = ['' => 'All', 'live' => 'Live', 'scheduled' => 'Scheduled', 'draft' => 'Drafts', 'archived' => 'Archived'];
    $current = request('status', '');
@endphp
<div class="content-header">
    <div>
        <h5>Insights articles</h5>
        <p class="page-subtitle">Guides and articles for worldweb-directory.com/insights. An article is public once it is published and its date has passed.</p>
    </div>
    <a href="{{ route('insight_article_create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New article</a>
</div>
<x-flash />

<div class="card">
    <div class="card-header insight-filters">
        <nav class="nav nav-pills insight-tabs" aria-label="Status">
            @foreach ($filters as $value => $label)
                @php
                    $n = match ($value) { '' => $counts->total, 'live' => $counts->live, 'scheduled' => $counts->scheduled, 'draft' => $counts->drafts, default => null };
                @endphp
                <a class="nav-link {{ $current === $value ? 'active' : '' }}" href="{{ route('insight_articles', array_filter(array_merge(request()->except('page', 'status'), ['status' => $value]))) }}">
                    {{ $label }}@if ($n !== null) <span class="insight-count">{{ (int) $n }}</span>@endif
                </a>
            @endforeach
        </nav>
        <form class="insight-search" method="GET" action="{{ route('insight_articles') }}">
            <input type="hidden" name="status" value="{{ $current }}">
            <select name="topic" class="form-select form-select-sm" aria-label="Topic" onchange="this.form.submit()">
                <option value="">All topics</option>
                @foreach ($topics as $topic)
                    <option value="{{ $topic->topic_id }}" @selected((int) request('topic') === $topic->topic_id)>{{ $topic->name }}</option>
                @endforeach
            </select>
            <select name="author" class="form-select form-select-sm" aria-label="Author" onchange="this.form.submit()">
                <option value="">All authors</option>
                @foreach ($authors as $author)
                    <option value="{{ $author->author_id }}" @selected((int) request('author') === $author->author_id)>{{ $author->name }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search titles" aria-label="Search titles">
        </form>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 insight-table">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Topic</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Published</th>
                    <th>Updated</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($articles as $article)
                    @php
                        $edit_url = route('edit_insight_article', encrypt($article->article_id));
                        $state = $article->public_state();
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ $edit_url }}" class="d-block fw-semi-bold">{{ $article->title }}</a>
                            <div class="user-sub">
                                /insights/{{ $article->slug }}
                                @if ($article->is_featured)<span class="badge badge-subtle-warning ms-1"><i class="bi bi-star-fill"></i> Featured</span>@endif
                            </div>
                        </td>
                        <td class="fs-10">{{ optional($article->topic)->name ?? '–' }}</td>
                        <td class="fs-10">{{ optional($article->author)->name ?? '–' }}</td>
                        <td>{!! \App\Helpers\InsightLinks::status_badge($state) !!}</td>
                        <td class="fs-10 text-nowrap">{{ $article->published_at ? $article->published_at->copy()->setTimezone($tz)->format('j M Y, H:i') : '–' }}</td>
                        <td class="fs-10 text-nowrap">{{ $article->updated_at ? $article->updated_at->copy()->setTimezone($tz)->format('j M Y, H:i') : '–' }}</td>
                        <td class="text-nowrap text-end">
                            @if ($state === 'live')
                                <a class="btn btn-light btn-sm" href="{{ $article->public_url() }}" target="_blank" rel="noopener" title="Open on the site"><i class="bi bi-box-arrow-up-right"></i></a>
                            @endif
                            <a class="btn btn-light btn-sm" href="{{ $edit_url }}" title="Edit"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-600">
                            <i class="bi bi-journal-richtext d-block fs-6 mb-2"></i>
                            @if (request()->hasAny(['status', 'topic', 'author', 'q']) && (request('status') || request('topic') || request('author') || request('q')))
                                No articles match these filters.
                            @else
                                No articles yet. <a href="{{ route('insight_article_create') }}">Write the first one</a>.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($articles->hasPages())
        <div class="card-footer">{{ $articles->links() }}</div>
    @endif
</div>
@endsection
