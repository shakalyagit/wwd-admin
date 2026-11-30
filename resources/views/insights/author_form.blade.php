@extends('layouts.main')
@section('content')
@php
    $is_new = !$author->exists;
    $action = $is_new ? route('insight_author_store') : route('edit_insight_author_action', encrypt($author->author_id));
    $photo = $author->photo;
    $limit_mb = max(1, round($upload_limit / 1024));
@endphp
<div class="content-header">
    <div>
        <div class="page-breadcrumb"><a href="{{ route('insight_authors') }}"><i class="bi bi-arrow-left"></i> Insights authors</a></div>
        <h5>{{ $is_new ? 'New author' : $author->name }}</h5>
        <p class="page-subtitle">A real person, with details they are happy to show publicly. Only add qualifications that can be checked.</p>
    </div>
    @unless ($is_new)
        <form action="{{ route('delete_insight_author', encrypt($author->author_id)) }}" method="POST" onsubmit="return confirm('Delete this author profile? This can\'t be undone.');">
            @csrf
            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
        </form>
    @endunless
</div>
<x-flash />

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate>
    @csrf
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="name">Name</label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $author->name) }}" maxlength="90">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="slug">Web address</label>
                            <input type="text" name="slug" id="slug" class="form-control font-monospace @error('slug') is-invalid @enderror" value="{{ old('slug', $author->slug) }}" maxlength="100" placeholder="made from the name">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">/insights/author/…</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="job_title">Job title</label>
                            <input type="text" name="job_title" id="job_title" class="form-control" value="{{ old('job_title', $author->job_title) }}" maxlength="120" placeholder="e.g. Editor, WWD Insights">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="bio">Short bio</label>
                            <textarea name="bio" id="bio" rows="5" class="form-control @error('bio') is-invalid @enderror" maxlength="1500" placeholder="Two or three sentences: what they write about and their experience.">{{ old('bio', $author->bio) }}</textarea>
                            @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="credentials">Qualifications <span class="text-600">(optional)</span></label>
                            <input type="text" name="credentials" id="credentials" class="form-control" value="{{ old('credentials', $author->credentials) }}" maxlength="255" placeholder="e.g. Chartered Accountant (ICAI)">
                            <div class="form-text">Only qualifications that can be checked. Leave empty if none.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header"><h5>Links</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="linkedin_url">LinkedIn</label>
                            <input type="url" name="linkedin_url" id="linkedin_url" class="form-control @error('linkedin_url') is-invalid @enderror" value="{{ old('linkedin_url', $author->linkedin_url) }}" maxlength="300" placeholder="https://www.linkedin.com/in/…">
                            @error('linkedin_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="website_url">Website</label>
                            <input type="url" name="website_url" id="website_url" class="form-control @error('website_url') is-invalid @enderror" value="{{ old('website_url', $author->website_url) }}" maxlength="300" placeholder="https://…">
                            @error('website_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="other_links">Other professional links <span class="text-600">(optional, one per line, up to 5)</span></label>
                            <textarea name="other_links" id="other_links" rows="2" class="form-control" maxlength="1500">{{ old('other_links', $author->other_links) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-header"><h5>Photo</h5></div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if ($photo)
                            <img class="insight-avatar lg" src="{{ $photo->url(400) }}" alt="" width="72" height="72">
                        @else
                            <span class="insight-avatar lg">{{ $is_new ? '?' : $author->initials() }}</span>
                        @endif
                        <span class="text-600 fs-10">A clear, recent photo of the person's face. It's cropped to a square.</span>
                    </div>
                    <input type="file" name="photo" id="photo" class="form-control @error('photo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">JPG, PNG or WebP, at least 400 × 400 px, up to {{ $limit_mb }} MB.</div>
                    @if ($photo)
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                            <label class="form-check-label" for="remove_photo">Remove the photo (initials show instead)</label>
                        </div>
                    @endif
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1" @checked(session()->hasOldInput() ? old('is_active') === '1' : ($is_new || $author->is_active))>
                        <label class="form-check-label" for="is_active">On: the author page shows on the site</label>
                    </div>
                    <label class="form-label" for="user_id">WWD Admin login <span class="text-600">(optional)</span></label>
                    <select name="user_id" id="user_id" class="form-select">
                        <option value="">None</option>
                        @foreach ($admins as $admin)
                            <option value="{{ $admin->id }}" @selected((int) old('user_id', $author->user_id) === $admin->id)>{{ trim($admin->first_name . ' ' . $admin->last_name) ?: $admin->email }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">New articles written by this login get this author automatically.</div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $is_new ? 'Add author' : 'Save author' }}</button>
        </div>
    </div>
</form>
@endsection
