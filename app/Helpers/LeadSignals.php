<?php

namespace App\Helpers;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lead rules shared by the Leads page and the daily trigger emails (notifications:lead-triggers).
 *
 * Sources: business_owner_events (WWD Business, UTC) and business_stats_daily (WWD Listing).
 * "Paying" = Featured (businesses.business_status = 'P') or a PayPal subscription being activated, like WWD Business.
 */
class LeadSignals
{
    // Email templates sent by the triggers (template_key = notification_logs.type)
    public const UPGRADE_FOLLOWUP = 'upgrade_followup';
    public const FEATURED_NUDGE = 'featured_nudge';
    public const LISTING_INTEREST = 'listing_interest';
    public const MONTHLY_REPORT = 'monthly_performance';
    public const TRIGGER_TYPES = [self::UPGRADE_FOLLOWUP, self::LISTING_INTEREST, self::FEATURED_NUDGE, self::MONTHLY_REPORT];

    // Trigger thresholds
    public const FOLLOWUP_AFTER_HOURS = 24;   // upgrade click at least this old…
    public const FOLLOWUP_WITHIN_DAYS = 7;    // …and not older than this
    public const NUDGE_LOGIN_DAYS = 3;        // logged in on this many different days…
    public const NUDGE_WINDOW_DAYS = 7;       // …in this many days
    public const INTEREST_MIN_VIEWS = 5;      // unclaimed listing: views in the window, or
    public const INTEREST_MIN_CLICKS = 1;     // website/phone/directions clicks in the window
    public const INTEREST_WINDOW_DAYS = 7;
    public const REPORT_MIN_VIEWS = 10;       // monthly report only when there's something to show
    public const REPEAT_DAYS = 30;            // the same trigger email at most once in this many days
    public const QUIET_DAYS = 3;              // at most one trigger email per business in this many days

    // Leads page bands
    public const HOT_DAYS = 14;               // upgrade click or PayPal cancel within these days
    public const WARM_DAYS = 14;
    public const WARM_LOGIN_DAYS = 3;
    public const WARM_PLAN_VIEWS = 2;
    public const INTEREST_PAGE_DAYS = 30;

    public static function tracking_ready(): array
    {
        static $ready = null;
        return $ready ??= ['owner' => Schema::hasTable('business_owner_events'), 'visitors' => Schema::hasTable('business_stats_daily')];
    }

    /** Businesses that pay (Featured, or PayPal subscription being activated): never lead-emailed about upgrading. */
    public static function paying_ids(): Collection
    {
        return DB::table('businesses')->where('business_status', 'P')->pluck('business_id')
            ->merge(DB::table('subscriptions')->whereIn('status', ['ACTIVE', 'APPROVED'])->pluck('business_id'))
            ->map(fn($id) => (int) $id)->unique()->values();
    }

    /** Owner activity per business since $since, keyed by business_id. */
    public static function owner_stats(Carbon $since): Collection
    {
        if (!self::tracking_ready()['owner']) {
            return collect();
        }
        return DB::table('business_owner_events')
            ->whereNotNull('business_id')
            ->where('created_at', '>=', $since)
            ->groupBy('business_id')
            ->selectRaw("business_id,
                SUM(event = 'login') as logins,
                COUNT(DISTINCT CASE WHEN event = 'login' THEN DATE(created_at) END) as login_days,
                SUM(event = 'plan_view') + SUM(event = 'pricing_view') as plan_views,
                SUM(event = 'upgrade_click') as upgrade_clicks,
                SUM(event = 'checkout_cancel') as checkout_cancels,
                MAX(CASE WHEN event IN ('upgrade_click', 'checkout_cancel') THEN created_at END) as last_upgrade_at,
                MAX(created_at) as last_event_at")
            ->get()
            ->keyBy('business_id');
    }

    /** Visitor numbers per business between two dates (inclusive), keyed by business_id. */
    public static function visitor_stats(Carbon $from, Carbon $to): Collection
    {
        if (!self::tracking_ready()['visitors']) {
            return collect();
        }
        return DB::table('business_stats_daily')
            ->whereBetween('stat_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('business_id')
            ->selectRaw('business_id, SUM(impressions) as impressions, SUM(views) as views, SUM(website_clicks) as website_clicks,
                SUM(phone_clicks) as phone_clicks, SUM(direction_clicks) as direction_clicks,
                SUM(website_clicks + phone_clicks + direction_clicks) as clicks')
            ->get()
            ->keyBy('business_id');
    }

    /** Last time each trigger email was sent to each business: [business_id][type] => Carbon. */
    public static function last_trigger_emails(array $business_ids): array
    {
        $last = [];
        if (!$business_ids) {
            return $last;
        }
        DB::table('notification_logs')
            ->whereIn('type', self::TRIGGER_TYPES)
            ->where('status', 'sent')
            ->whereIn('business_id', $business_ids)
            ->groupBy('business_id', 'type')
            ->selectRaw('business_id, type, MAX(sent_at) as sent_at')
            ->get()
            ->each(function ($row) use (&$last) {
                $last[$row->business_id][$row->type] = Carbon::parse($row->sent_at);
            });
        return $last;
    }

    /**
     * Leads for the admin page: hot (upgrade clicked or PayPal cancelled), warm (comes back often / looks at plans),
     * interest (unclaimed listing that visitors look at). Each row has plain-English reasons.
     */
    public static function leads(): Collection
    {
        $now = now();
        $owner = self::owner_stats($now->copy()->subDays(max(self::HOT_DAYS, self::WARM_DAYS)));
        $visitors = self::visitor_stats($now->copy()->subDays(self::INTEREST_PAGE_DAYS - 1), $now);
        $paying = self::paying_ids()->flip();

        $leads = collect();
        foreach ($owner as $business_id => $o) {
            if ($paying->has($business_id)) {
                continue;
            }
            $v = $visitors->get($business_id);
            $reasons = [];
            $band = null;
            if (($o->upgrade_clicks || $o->checkout_cancels) && $o->last_upgrade_at && Carbon::parse($o->last_upgrade_at)->gte($now->copy()->subDays(self::HOT_DAYS))) {
                $band = 'hot';
                if ($o->upgrade_clicks) {
                    $reasons[] = 'Clicked Upgrade ' . $o->upgrade_clicks . ' ' . \Illuminate\Support\Str::plural('time', $o->upgrade_clicks);
                }
                if ($o->checkout_cancels) {
                    $reasons[] = 'Cancelled at PayPal';
                }
            } elseif ($o->login_days >= self::WARM_LOGIN_DAYS || $o->plan_views >= self::WARM_PLAN_VIEWS) {
                $band = 'warm';
            }
            if (!$band) {
                continue;
            }
            if ($o->login_days) {
                $reasons[] = $o->logins . ' ' . \Illuminate\Support\Str::plural('login', $o->logins) . ' on ' . $o->login_days . ' ' . \Illuminate\Support\Str::plural('day', $o->login_days);
            }
            if ($o->plan_views) {
                $reasons[] = 'Viewed plans ' . $o->plan_views . 'x';
            }
            if ($v && $v->views) {
                $reasons[] = number_format($v->views) . ' profile views';
            }
            $leads->push((object) [
                'business_id' => (int) $business_id, 'band' => $band, 'reasons' => $reasons,
                'last_activity' => Carbon::parse($o->last_event_at), 'views' => (int) ($v->views ?? 0), 'clicks' => (int) ($v->clicks ?? 0),
            ]);
        }

        // Unclaimed listings that visitors look at: a claim lead
        $unclaimed = DB::table('businesses')->where('is_claimed', 0)->where('is_admin_verified', 1)
            ->whereIn('business_id', $visitors->keys())->pluck('business_id');
        foreach ($unclaimed as $business_id) {
            $v = $visitors->get($business_id);
            if ($v->views < self::INTEREST_MIN_VIEWS && $v->clicks < self::INTEREST_MIN_CLICKS) {
                continue;
            }
            $reasons = [number_format($v->views) . ' profile views'];
            if ($v->clicks) {
                $reasons[] = $v->clicks . ' website / phone ' . \Illuminate\Support\Str::plural('click', $v->clicks);
            }
            $reasons[] = 'Not claimed yet';
            $leads->push((object) [
                'business_id' => (int) $business_id, 'band' => 'interest', 'reasons' => $reasons,
                'last_activity' => null, 'views' => (int) $v->views, 'clicks' => (int) $v->clicks,
            ]);
        }

        return $leads;
    }
}
