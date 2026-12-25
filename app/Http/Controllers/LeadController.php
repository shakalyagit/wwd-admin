<?php

namespace App\Http\Controllers;

use App\Helpers\LeadSignals;
use App\Models\AdminLeadStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeadController extends Controller
{
    public const BANDS = [
        'hot'      => ['Hot', 'bi-fire', 'Still on Free, and clicked Upgrade or cancelled at PayPal in the last 14 days, or had customer messages locked by the Free limit in the last 30.'],
        'warm'     => ['Warm', 'bi-thermometer-half', 'Logged in on 2+ days or looked at plans in the last 14 days, or got customer messages in the last 30.'],
        'interest' => ['Unclaimed interest', 'bi-eye', 'Not claimed yet, but visitors viewed it 3+ times, clicked or messaged the listing in the last 30 days.'],
    ];

    public function leads(Request $request)
    {
        $band = array_key_exists($request->band, self::BANDS) ? $request->band : 'hot';
        $show = in_array($request->show, ['open', 'contacted', 'not_interested', 'all'], true) ? $request->show : 'open';
        $tracking = LeadSignals::tracking_ready();

        $leads = LeadSignals::leads();
        $ids = $leads->pluck('business_id')->all();

        $businesses = DB::table('businesses')
            ->leftJoin('users', 'businesses.user_id', '=', 'users.id')
            ->leftJoin('categories', 'businesses.category_id', '=', 'categories.category_id')
            ->whereIn('businesses.business_id', $ids)
            ->select('businesses.business_id', 'businesses.business_name', 'businesses.business_website', 'businesses.business_email',
                'businesses.country_code', 'businesses.business_phone', 'businesses.notifications_paused',
                'users.first_name', 'users.last_name', 'categories.cat_name as category_name')
            ->get()->keyBy('business_id');
        $statuses = AdminLeadStatus::whereIn('business_id', $ids)->get()->keyBy('business_id');
        $emails = LeadSignals::last_trigger_emails($ids);

        $leads = $leads->filter(fn($lead) => $businesses->has($lead->business_id))->map(function ($lead) use ($businesses, $statuses, $emails) {
            $lead->business = $businesses->get($lead->business_id);
            $lead->status = $statuses->get($lead->business_id);
            $last = collect($emails[$lead->business_id] ?? [])->sortDesc();
            $lead->last_email = $last->isNotEmpty() ? [$last->keys()->first(), $last->first()] : null;
            return $lead;
        });

        // Counts per band for the tabs (open leads only: not marked contacted / not interested)
        $counts = $leads->filter(fn($lead) => !$lead->status)->countBy('band');

        $rows = $leads->where('band', $band)->filter(function ($lead) use ($show) {
            $status = $lead->status->status ?? null;
            return $show === 'all' || ($show === 'open' ? !$status : $status === $show);
        });
        if ($q = trim((string) $request->q)) {
            $rows = $rows->filter(fn($lead) => stripos($lead->business->business_name . ' ' . $lead->business->business_website . ' ' . $lead->business->business_email, $q) !== false);
        }
        $rows = $rows->sortByDesc(fn($lead) => [$lead->last_activity ? $lead->last_activity->timestamp : 0, $lead->views])->values();

        return view('leads.index', compact('band', 'show', 'rows', 'counts', 'tracking'));
    }

    public function lead_status_action(Request $request)
    {
        $request->validate([
            'business_id' => 'required|integer|exists:businesses,business_id',
            'status'      => 'nullable|in:' . implode(',', array_keys(AdminLeadStatus::STATUSES)),
            'note'        => 'nullable|string|max:500',
        ]);

        if (!$request->status) {
            AdminLeadStatus::where('business_id', $request->business_id)->delete();
            return redirect()->back()->with('success', 'Lead moved back to open.');
        }

        AdminLeadStatus::updateOrCreate(
            ['business_id' => $request->business_id],
            ['status' => $request->status, 'note' => $request->note, 'updated_by' => Auth::id()]
        );
        return redirect()->back()->with('success', 'Lead marked as ' . strtolower(AdminLeadStatus::STATUSES[$request->status]) . '.');
    }
}
