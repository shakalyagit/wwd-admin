<?php

namespace App\Console\Commands;

use App\Helpers\LeadSignals;
use App\Helpers\NotificationSender;
use App\Models\Business;
use App\Models\EmailTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendLeadTriggers extends Command
{
    protected $signature = 'notifications:lead-triggers {--dry-run : List who would be emailed without sending}';

    protected $description = 'Lead emails from owner and visitor activity: upgrade not finished, unclaimed listing with visitors, active owner, monthly report';

    public function handle(): int
    {
        $ready = LeadSignals::tracking_ready();
        if (!$ready['owner'] && !$ready['visitors']) {
            $this->info('Lead triggers: no tracking tables yet. Nothing sent.');
            return self::SUCCESS;
        }

        $templates = EmailTemplate::whereIn('template_key', LeadSignals::TRIGGER_TYPES)->where('is_active', 1)->get()->keyBy('template_key');
        if ($templates->isEmpty()) {
            $this->info('Lead triggers: all lead templates are switched off. Nothing sent.');
            return self::SUCCESS;
        }

        $dry_run = $this->option('dry-run');
        $now = now('UTC');
        $today = $now->copy()->startOfDay();
        $paying = LeadSignals::paying_ids()->flip();

        // Candidates per business in priority order: [type, step, extra placeholder values]
        $candidates = [];
        $add = function ($business_id, $type, $step = null, array $extra = []) use (&$candidates, $templates) {
            if ($templates->has($type)) {
                $candidates[(int) $business_id][] = [$type, $step, $extra];
            }
        };

        $owner = LeadSignals::owner_stats($now->copy()->subDays(max(LeadSignals::FOLLOWUP_WITHIN_DAYS, LeadSignals::NUDGE_WINDOW_DAYS)));
        $recent = $now->copy()->subHours(LeadSignals::FOLLOWUP_AFTER_HOURS);
        $window = $now->copy()->subDays(LeadSignals::FOLLOWUP_WITHIN_DAYS);

        // 1 · Upgrade not finished: the last Upgrade click / PayPal cancel is 1 to 7 days old (a newer click waits a day)
        foreach ($owner as $business_id => $o) {
            if (!$paying->has($business_id) && $o->last_upgrade_at) {
                $at = Carbon::parse($o->last_upgrade_at, 'UTC');
                if ($at->lte($recent) && $at->gte($window)) {
                    $add($business_id, LeadSignals::UPGRADE_FOLLOWUP);
                }
            }
        }

        // 2 · Unclaimed listing with visitors in the last 7 days
        $visitors = LeadSignals::visitor_stats($today->copy()->subDays(LeadSignals::INTEREST_WINDOW_DAYS - 1), $today);
        $interested = $visitors->filter(fn($v) => $v->views >= LeadSignals::INTEREST_MIN_VIEWS || $v->clicks >= LeadSignals::INTEREST_MIN_CLICKS);
        if ($interested->isNotEmpty()) {
            $unclaimed = DB::table('businesses')->whereIn('business_id', $interested->keys())->where('is_claimed', 0)->pluck('business_id');
            foreach ($unclaimed as $business_id) {
                $v = $interested->get($business_id);
                $add($business_id, LeadSignals::LISTING_INTEREST, null, [
                    'Views'  => number_format($v->views) . ' profile ' . \Illuminate\Support\Str::plural('view', (int) $v->views),
                    'Clicks' => number_format($v->clicks) . ' website or phone ' . \Illuminate\Support\Str::plural('click', (int) $v->clicks),
                    'Days'   => LeadSignals::INTEREST_WINDOW_DAYS,
                ]);
            }
        }

        // 3 · Active owner: logged in on 3+ different days in the last 7
        $nudge_since = $now->copy()->subDays(LeadSignals::NUDGE_WINDOW_DAYS);
        $nudge = LeadSignals::NUDGE_WINDOW_DAYS === LeadSignals::FOLLOWUP_WITHIN_DAYS ? $owner : LeadSignals::owner_stats($nudge_since);
        foreach ($nudge as $business_id => $o) {
            if (!$paying->has($business_id) && $o->login_days >= LeadSignals::NUDGE_LOGIN_DAYS) {
                $add($business_id, LeadSignals::FEATURED_NUDGE);
            }
        }

        // 4 · Monthly report for last month (step = YYMM, e.g. 2611 for November 2026: notification_logs.step is a small
        //     integer; each month is sent once even if a run is missed)
        if ($templates->has(LeadSignals::MONTHLY_REPORT)) {
            $month_start = $today->copy()->subMonthNoOverflow()->startOfMonth();
            $month = LeadSignals::visitor_stats($month_start, $month_start->copy()->endOfMonth())
                ->filter(fn($v) => $v->views >= LeadSignals::REPORT_MIN_VIEWS);
            if ($month->isNotEmpty()) {
                $claimed = DB::table('businesses')->whereIn('business_id', $month->keys())->where('is_claimed', 1)->pluck('business_id');
                $step = (int) $month_start->format('ym');
                $done = DB::table('notification_logs')->where('type', LeadSignals::MONTHLY_REPORT)->where('step', $step)
                    ->where('status', 'sent')->pluck('business_id')->flip();
                foreach ($claimed as $business_id) {
                    if ($paying->has($business_id) || $done->has($business_id)) {
                        continue;
                    }
                    $v = $month->get($business_id);
                    $add($business_id, LeadSignals::MONTHLY_REPORT, $step, [
                        'Month' => $month_start->format('F Y'), 'Impressions' => number_format($v->impressions), 'Views' => number_format($v->views),
                        'WebsiteClicks' => number_format($v->website_clicks), 'PhoneClicks' => number_format($v->phone_clicks + $v->direction_clicks),
                    ]);
                }
            }
        }

        if (!$candidates) {
            $this->info('Lead emails sent: 0, failed: 0');
            return self::SUCCESS;
        }

        $ids = array_keys($candidates);
        $businesses = Business::whereIn('business_id', $ids)
            ->where('notifications_paused', 0)
            ->where('is_admin_verified', '!=', 2)
            ->whereNotNull('business_email')->where('business_email', '!=', '')
            ->get()->keyBy('business_id');
        $owners = User::whereIn('id', $businesses->pluck('user_id')->filter())->get(['id', 'first_name', 'last_name'])->keyBy('id');
        $last = LeadSignals::last_trigger_emails($ids);
        // Any email (reminders and invites too) in the quiet gap holds the lead email back
        $quiet = DB::table('notification_logs')->whereIn('business_id', $ids)->where('status', 'sent')
            ->where('sent_at', '>=', $now->copy()->subDays(LeadSignals::QUIET_DAYS))->pluck('business_id')->flip();
        $repeat_since = $now->copy()->subDays(LeadSignals::REPEAT_DAYS);

        $sent = 0;
        $failed = 0;
        foreach ($candidates as $business_id => $options) {
            $business = $businesses->get($business_id);
            if (!$business || $quiet->has($business_id)) {
                continue;
            }
            // The first trigger in priority order that this business hasn't had in the last 30 days
            $pick = collect($options)->first(fn($option) => $option[0] === LeadSignals::MONTHLY_REPORT
                || !isset($last[$business_id][$option[0]]) || $last[$business_id][$option[0]]->lt($repeat_since));
            if (!$pick) {
                continue;
            }
            [$type, $step, $extra] = $pick;

            if ($dry_run) {
                $this->line("Would send {$type} to #{$business_id} {$business->business_email}");
                continue;
            }
            $log = NotificationSender::send($templates->get($type), $business, $owners->get($business->user_id), $step, 'auto', $extra);
            $log && $log->status === 'sent' ? $sent++ : $failed++;
        }

        $this->info("Lead emails sent: {$sent}, failed: {$failed}");
        return self::SUCCESS;
    }
}
