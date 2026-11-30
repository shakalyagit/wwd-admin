@extends('layouts.main')
@section('content')
<div class="content-header">
    <div>
        <h5>Insights topics</h5>
        <p class="page-subtitle">The sections of WWD Insights, in this order. A topic shows on the site while it is on; its page stays out of Google until it has 3 live articles.</p>
    </div>
    <a href="{{ route('insight_topic_create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New topic</a>
</div>
<x-flash />

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 insight-table">
            <thead>
                <tr>
                    <th>Topic</th>
                    <th>Web address</th>
                    <th class="text-end">Live articles</th>
                    <th class="text-end">All articles</th>
                    <th>Status</th>
                    <th class="text-end">Order</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($topics as $topic)
                    @php
                        [$tint, $ink] = $topic->colors();
                        $c = $counts->get($topic->topic_id);
                        $edit_url = route('edit_insight_topic', encrypt($topic->topic_id));
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ $edit_url }}" class="insight-topic-name">
                                <span class="insight-topic-ic" style="background:{{ $tint }};color:{{ $ink }}">{!! $topic->icon_svg() !!}</span>
                                <span><b>{{ $topic->name }}</b><small class="user-sub d-block">{{ Str::limit($topic->description, 90) }}</small></span>
                            </a>
                        </td>
                        <td class="fs-10 font-monospace">/insights/category/{{ $topic->slug }}</td>
                        <td class="text-end font-monospace">{{ (int) optional($c)->live }}</td>
                        <td class="text-end font-monospace">{{ (int) optional($c)->total }}</td>
                        <td>
                            @if ($topic->is_active)
                                <span class="badge rounded-pill badge-subtle-success">On</span>
                            @else
                                <span class="badge rounded-pill badge-subtle-dark">Off</span>
                            @endif
                        </td>
                        <td class="text-end font-monospace">{{ $topic->sort_order }}</td>
                        <td class="text-end"><a class="btn btn-light btn-sm" href="{{ $edit_url }}" title="Edit topic"><i class="bi bi-pencil"></i></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
