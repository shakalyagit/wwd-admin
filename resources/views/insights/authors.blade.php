@extends('layouts.main')
@section('content')
<div class="content-header">
    <div>
        <h5>Insights authors</h5>
        <p class="page-subtitle">The real people who write WWD Insights. Each author has a public page with their photo, short bio and articles.</p>
    </div>
    <a href="{{ route('insight_author_create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New author</a>
</div>
<x-flash />

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 insight-table">
            <thead>
                <tr>
                    <th>Author</th>
                    <th>Web address</th>
                    <th class="text-end">Live articles</th>
                    <th class="text-end">All articles</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($authors as $author)
                    @php
                        $c = $counts->get($author->author_id);
                        $edit_url = route('edit_insight_author', encrypt($author->author_id));
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ $edit_url }}" class="insight-topic-name">
                                @if ($author->photo)
                                    <img class="insight-avatar" src="{{ $author->photo->url(400) }}" alt="" width="40" height="40">
                                @else
                                    <span class="insight-avatar">{{ $author->initials() }}</span>
                                @endif
                                <span><b>{{ $author->name }}</b><small class="user-sub d-block">{{ $author->job_title ?: '–' }}</small></span>
                            </a>
                        </td>
                        <td class="fs-10 font-monospace">/insights/author/{{ $author->slug }}</td>
                        <td class="text-end font-monospace">{{ (int) optional($c)->live }}</td>
                        <td class="text-end font-monospace">{{ (int) optional($c)->total }}</td>
                        <td>
                            @if ($author->is_active)
                                <span class="badge rounded-pill badge-subtle-success">On</span>
                            @else
                                <span class="badge rounded-pill badge-subtle-dark">Off</span>
                            @endif
                        </td>
                        <td class="text-end"><a class="btn btn-light btn-sm" href="{{ $edit_url }}" title="Edit author"><i class="bi bi-pencil"></i></a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-600">
                            <i class="bi bi-person-badge d-block fs-6 mb-2"></i>No authors yet. <a href="{{ route('insight_author_create') }}">Add the first writer</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
