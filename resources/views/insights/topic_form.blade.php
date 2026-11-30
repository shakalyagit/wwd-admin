@extends('layouts.main')
@section('content')
@php
    $is_new = !$topic->exists;
    $action = $is_new ? route('insight_topic_store') : route('edit_insight_topic_action', encrypt($topic->topic_id));
    $icon = old('icon', $topic->icon ?: 'book');
    $color = old('color', $topic->color ?: 'blue');
@endphp
<div class="content-header">
    <div>
        <div class="page-breadcrumb"><a href="{{ route('insight_topics') }}"><i class="bi bi-arrow-left"></i> Insights topics</a></div>
        <h5>{{ $is_new ? 'New topic' : $topic->name }}</h5>
        <p class="page-subtitle">A section of WWD Insights with its own page, icon and colour.</p>
    </div>
    @unless ($is_new)
        <form action="{{ route('delete_insight_topic', encrypt($topic->topic_id)) }}" method="POST" onsubmit="return confirm('Delete this topic? This can\'t be undone.');">
            @csrf
            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
        </form>
    @endunless
</div>
<x-flash />

<form action="{{ $action }}" method="POST" novalidate>
    @csrf
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="name">Name</label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $topic->name) }}" maxlength="80">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="slug">Web address</label>
                            <input type="text" name="slug" id="slug" class="form-control font-monospace @error('slug') is-invalid @enderror" value="{{ old('slug', $topic->slug) }}" maxlength="90" placeholder="made from the name">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">/insights/category/… @unless ($is_new) Changing it changes the page's address. @endunless</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="description">Description</label>
                            <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror" maxlength="300">{{ old('description', $topic->description) }}</textarea>
                            <div class="form-text">One sentence on the topic page and the Insights home.</div>
                        </div>
                        <div class="col-12">
                            <span class="form-label d-block">Icon</span>
                            <div class="insight-pick">
                                @foreach (\App\Models\InsightTopic::ICONS as $key => $svg)
                                    <input type="radio" class="btn-check" name="icon" id="icon_{{ $key }}" value="{{ $key }}" @checked($icon === $key)>
                                    <label class="btn btn-outline-secondary" for="icon_{{ $key }}" title="{{ ucfirst($key) }}">
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $svg !!}</svg>
                                        <span class="visually-hidden">{{ $key }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12">
                            <span class="form-label d-block">Colour</span>
                            <div class="insight-pick">
                                @foreach (\App\Models\InsightTopic::COLORS as $key => [$label, $tint, $ink])
                                    <input type="radio" class="btn-check" name="color" id="color_{{ $key }}" value="{{ $key }}" @checked($color === $key)>
                                    <label class="btn btn-outline-secondary insight-swatch" for="color_{{ $key }}"><span style="background:{{ $tint }};border-color:{{ $ink }}"></span>{{ $label }}</label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-header"><h5>On the site</h5></div>
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1" @checked(session()->hasOldInput() ? old('is_active') === '1' : $topic->is_active)>
                        <label class="form-check-label" for="is_active">On: show this topic on the site</label>
                    </div>
                    <label class="form-label" for="sort_order">Order</label>
                    <input type="number" name="sort_order" id="sort_order" class="form-control w-50" value="{{ old('sort_order', $topic->sort_order) }}" min="0" max="999">
                    <div class="form-text">Lowest first, in the topic tabs and lists.</div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header"><h5>Search (SEO)</h5></div>
                <div class="card-body">
                    <label class="form-label" for="seo_title">Search title <span class="text-600">(optional)</span></label>
                    <input type="text" name="seo_title" id="seo_title" class="form-control mb-3" value="{{ old('seo_title', $topic->seo_title) }}" maxlength="70">
                    <label class="form-label" for="seo_description">Search description <span class="text-600">(optional; empty = the description)</span></label>
                    <textarea name="seo_description" id="seo_description" rows="2" class="form-control" maxlength="170">{{ old('seo_description', $topic->seo_description) }}</textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $is_new ? 'Add topic' : 'Save topic' }}</button>
        </div>
    </div>
</form>
@endsection
