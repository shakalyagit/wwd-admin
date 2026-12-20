@extends('layouts.main')
@section('content')
@php
    $bands = \App\Http\Controllers\LeadController::BANDS;
    $email_names = ['upgrade_followup' => 'Upgrade follow-up', 'featured_nudge' => 'Featured nudge', 'listing_interest' => 'Visitors, claim it', 'monthly_performance' => 'Monthly report'];
    $show_options = ['open' => 'Open', 'contacted' => 'Contacted', 'not_interested' => 'Not interested', 'all' => 'All'];
@endphp
<div class="content-header">
    <div>
        <h5>Leads</h5>
        <p class="page-subtitle">Owners likely to buy Featured, and unclaimed listings that visitors look at. Updated live from owner and visitor activity.</p>
    </div>
</div>
<x-flash />

@if (!$tracking['owner'] || !$tracking['visitors'])
<div class="alert alert-warning small"><i class="bi bi-exclamation-triangle"></i>
    {{ !$tracking['owner'] ? 'Owner activity (business_owner_events)' : 'Visitor numbers (business_stats_daily)' }} isn't set up yet, so some leads can't show. Run the lead tracking SQL.
</div>
@endif

<ul class="nav nav-tabs status-tabs">
    @foreach ($bands as $key => [$label, $icon])
    <li class="nav-item">
        <a class="nav-link {{ $band === $key ? 'active' : '' }}" href="{{ route('leads', ['band' => $key]) }}">
            <i class="bi {{ $icon }}"></i> {{ $label }}<span class="count {{ $key === 'hot' && ($counts[$key] ?? 0) ? 'is-alert' : '' }}">{{ number_format($counts[$key] ?? 0) }}</span>
        </a>
    </li>
    @endforeach
</ul>

<div class="card mt-3">
    <div class="card-header">
        <form method="GET" action="{{ route('leads') }}" class="users-toolbar">
            <input type="hidden" name="band" value="{{ $band }}">
            <div class="cat-search">
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Business, website or email…" autocomplete="off">
            </div>
            <select name="show" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Show">
                @foreach ($show_options as $key => $label)
                <option value="{{ $key }}" @selected($show === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="users-count ms-auto">{{ $bands[$band][2] }}</span>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 leads-table">
            <thead>
                <tr>
                    <th>Business</th>
                    <th>Why</th>
                    <th>Last activity</th>
                    <th>Last lead email</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $lead)
                @php $b = $lead->business; $owner = trim($b->first_name . ' ' . $b->last_name); @endphp
                <tr>
                    <td>
                        <a href="{{ route('edit_business', encrypt($lead->business_id)) }}" class="fw-medium text-900">{{ $b->business_name }}</a>
                        <div class="user-sub">{{ $b->category_name ?: 'No category' }}{{ $owner ? ' · ' . $owner : '' }}</div>
                        <div class="user-sub">
                            {{ $b->business_email }}@if ($b->business_phone) · {{ $b->country_code }} {{ $b->business_phone }}@endif
                            @if ($b->notifications_paused)<span class="badge rounded-pill badge-subtle-secondary ms-1">Emails paused</span>@endif
                        </div>
                    </td>
                    <td>
                        <div class="lead-reasons">
                            @foreach ($lead->reasons as $reason)
                            <span class="lead-reason">{{ $reason }}</span>
                            @endforeach
                        </div>
                    </td>
                    <td class="text-nowrap">{{ $lead->last_activity ? $lead->last_activity->diffForHumans() : '–' }}</td>
                    <td class="text-nowrap">
                        @if ($lead->last_email)
                        {{ $email_names[$lead->last_email[0]] ?? $lead->last_email[0] }}
                        <div class="user-sub">{{ $lead->last_email[1]->format('d M Y') }}</div>
                        @else
                        <span class="text-500">None yet</span>
                        @endif
                    </td>
                    <td>
                        @if ($lead->status)
                        <span class="badge rounded-pill {{ $lead->status->status === 'contacted' ? 'badge-subtle-primary' : 'badge-subtle-secondary' }}">{{ \App\Models\AdminLeadStatus::STATUSES[$lead->status->status] }}</span>
                        <div class="user-sub">{{ $lead->status->updated_at->format('d M Y') }}</div>
                        @if ($lead->status->note)<div class="user-sub lead-note" title="{{ $lead->status->note }}">{{ \Illuminate\Support\Str::limit($lead->status->note, 60) }}</div>@endif
                        @else
                        <span class="badge rounded-pill badge-subtle-warning">Open</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <button type="button" class="btn btn-light btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#leadModal"
                            data-business-id="{{ $lead->business_id }}" data-business-name="{{ $b->business_name }}"
                            data-status="{{ $lead->status->status ?? '' }}" data-note="{{ $lead->status->note ?? '' }}">
                            <i class="bi bi-pencil-square"></i> Update
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-600">
                        <i class="bi {{ $bands[$band][1] }} d-block fs-6 mb-2"></i>
                        No {{ $show === 'all' ? '' : strtolower($show_options[$show]) . ' ' }}{{ strtolower($bands[$band][0]) }} leads{{ request('q') ? ' match this search' : ' right now' }}.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="small text-600 mt-3 mb-0">
    <i class="bi bi-envelope"></i> The daily cron also emails these businesses (edit or switch off the emails under Email templates, "Lead: …"):
    upgrade not finished after a day, owners active on 3+ days a week, unclaimed listings with visitors, and a monthly report for claimed Free owners.
    At most one lead email per business every 3 days.
</p>

<div class="modal fade" id="leadModal" tabindex="-1" aria-labelledby="leadModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('lead_status_action') }}" class="modal-content">
            @csrf
            <input type="hidden" name="business_id" id="leadBusinessId">
            <div class="modal-header">
                <h5 class="modal-title" id="leadModalTitle">Update lead</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Status</label>
                <div class="d-flex flex-wrap gap-3 mb-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="status" value="" id="leadOpen"><label class="form-check-label" for="leadOpen">Open</label></div>
                    @foreach (\App\Models\AdminLeadStatus::STATUSES as $key => $label)
                    <div class="form-check"><input class="form-check-input" type="radio" name="status" value="{{ $key }}" id="lead_{{ $key }}"><label class="form-check-label" for="lead_{{ $key }}">{{ $label }}</label></div>
                    @endforeach
                </div>
                <label class="form-label" for="leadNote">Note (optional)</label>
                <textarea class="form-control" name="note" id="leadNote" rows="3" maxlength="500" placeholder="e.g. Called, wants a discount. Follow up in January."></textarea>
                <div class="form-text">Open leads count in the tabs. Contacted and not-interested leads are hidden unless you choose them under Show.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
@section('scripts')
<script>
    document.getElementById('leadModal').addEventListener('show.bs.modal', function(event) {
        const data = event.relatedTarget.dataset;
        document.getElementById('leadBusinessId').value = data.businessId;
        document.getElementById('leadModalTitle').textContent = 'Update lead: ' + data.businessName;
        document.getElementById('leadNote').value = data.note || '';
        const radio = this.querySelector('input[name=status][value="' + (data.status || '') + '"]');
        (radio || document.getElementById('leadOpen')).checked = true;
    });
</script>
@endsection
