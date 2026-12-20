<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lead signals for one business over the last N days, from three shared sources:
 * - business_owner_events (WWD Business): logins, plan/pricing page views, upgrade clicks, PayPal cancels
 * - business_stats_daily (WWD Listing): list impressions, profile views, website/phone/directions clicks
 * - notification_logs (WWD Admin): emails sent and clicked
 * A missing table counts as no activity, so the admin keeps working before the other projects are deployed.
 */
class BusinessActivity
{
    public static function summary($business, int $days = 30): array
    {
        $since = now()->subDays($days);
        $business_id = (int) $business->business_id;
        $user_id = (int) $business->user_id;

        $owner = [
            'logins' => 0, 'login_days' => 0, 'plan_views' => 0, 'pricing_views' => 0,
            'upgrade_clicks' => 0, 'checkout_cancels' => 0, 'last_upgrade_at' => null, 'last_upgrade_from' => null,
        ];
        $tracking = ['owner' => self::has('business_owner_events'), 'visitors' => self::has('business_stats_daily'),
            'messages' => self::has('business_inquiries')];

        if ($tracking['owner']) {
            $rows = DB::table('business_owner_events')
                ->where(function ($query) use ($business_id, $user_id) {
                    $query->where('business_id', $business_id);
                    if ($user_id) {
                        $query->orWhere(fn($q) => $q->whereNull('business_id')->where('user_id', $user_id));
                    }
                })
                ->where('created_at', '>=', $since)
                ->selectRaw("SUM(event = 'login') as logins,
                    COUNT(DISTINCT CASE WHEN event = 'login' THEN DATE(created_at) END) as login_days,
                    SUM(event = 'plan_view') as plan_views,
                    SUM(event = 'pricing_view') as pricing_views,
                    SUM(event = 'upgrade_click') as upgrade_clicks,
                    SUM(event = 'checkout_cancel') as checkout_cancels")
                ->first();
            foreach (['logins', 'login_days', 'plan_views', 'pricing_views', 'upgrade_clicks', 'checkout_cancels'] as $key) {
                $owner[$key] = (int) ($rows->$key ?? 0);
            }
            $last = DB::table('business_owner_events')->where('business_id', $business_id)->where('event', 'upgrade_click')
                ->orderByDesc('created_at')->first(['created_at', 'source']);
            if ($last) {
                $owner['last_upgrade_at'] = \Illuminate\Support\Carbon::parse($last->created_at);
                $owner['last_upgrade_from'] = $last->source;
            }
        }

        $visitors = ['impressions' => 0, 'views' => 0, 'website_clicks' => 0, 'phone_clicks' => 0, 'direction_clicks' => 0];
        if ($tracking['visitors']) {
            $row = DB::table('business_stats_daily')->where('business_id', $business_id)->where('stat_date', '>=', $since->toDateString())
                ->selectRaw('SUM(impressions) as impressions, SUM(views) as views, SUM(website_clicks) as website_clicks,
                    SUM(phone_clicks) as phone_clicks, SUM(direction_clicks) as direction_clicks')
                ->first();
            foreach ($visitors as $key => $zero) {
                $visitors[$key] = (int) ($row->$key ?? 0);
            }
        }

        // Customer messages ("Send a message" on WWD Listing); locked = over a Free business's monthly free messages
        $messages = ['total' => 0, 'locked' => 0, 'recent' => collect()];
        if ($tracking['messages']) {
            $row = DB::table('business_inquiries')->where('business_id', $business_id)->where('created_at', '>=', $since)
                ->selectRaw('COUNT(*) as total, SUM(is_locked) as locked')->first();
            $messages['total'] = (int) ($row->total ?? 0);
            $messages['locked'] = (int) ($row->locked ?? 0);
            $messages['recent'] = DB::table('business_inquiries')->where('business_id', $business_id)
                ->orderByDesc('created_at')->limit(3)->get(['name', 'email', 'message', 'is_locked', 'read_at', 'created_at']);
        }

        $email = DB::table('notification_logs')->where('business_id', $business_id)->where('sent_at', '>=', $since)
            ->selectRaw("SUM(status = 'sent') as sent, SUM(clicked_at IS NOT NULL) as clicked")->first();

        return [
            'days'       => $days,
            'tracking'   => $tracking,
            'last_login' => $user_id ? DB::table('users')->where('id', $user_id)->value('last_login_at') : null,
            'owner'      => $owner,
            'visitors'   => $visitors,
            'messages'   => $messages,
            'email'      => ['sent' => (int) ($email->sent ?? 0), 'clicked' => (int) ($email->clicked ?? 0)],
        ];
    }

    private static function has(string $table): bool
    {
        static $known = [];
        return $known[$table] ??= Schema::hasTable($table);
    }
}
