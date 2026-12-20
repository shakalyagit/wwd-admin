<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starting email templates, converted from the designs in "WWD/Email Template".
 * Only inserts keys that don't exist yet, so admin edits are never overwritten.
 */
class EmailTemplateSeeder extends Seeder
{
    // "View your listing" link in the claim invite (also appended to an existing listing_invite by a migration)
    public const LISTING_LINK = '<p style="text-align:center;"><a href="{{ListingURL}}" style="color:#dd3f3b; font-weight:600;">View your listing on WWD &rarr;</a></p>';
    public const LISTING_URL_VARIABLE = ['name' => 'ListingURL', 'sample' => 'https://worldweb-directory.com/review/sunrise-bakery', 'description' => 'The business\'s public page on WWD'];

    public function run(): void
    {
        $owner = ['name' => 'BusinessOwnerName', 'sample' => 'Priya Sharma', 'description' => 'Business owner full name'];
        $business = ['name' => 'BusinessName', 'sample' => 'Sunrise Bakery', 'description' => 'Business name'];
        $login = ['name' => 'LoginURL', 'sample' => 'https://biz.worldweb-directory.com/login', 'description' => 'WWD Business login page'];
        $user = ['name' => 'UserName', 'sample' => 'Priya Sharma', 'description' => 'Recipient full name'];
        $plan = ['name' => 'PlanURL', 'sample' => 'https://biz.worldweb-directory.com/plan', 'description' => 'Owner\'s Plan & billing page on WWD Business'];
        $unsubscribe = ['name' => 'UnsubscribeURL', 'sample' => 'https://webadmin.worldweb-directory.com/unsubscribe/123', 'description' => 'Stops all reminder emails for this business'];

        $templates = [
            [
                'template_key'    => 'business_submitted',
                'name'            => 'Business submitted',
                'description'     => 'Sent by WWD Business right after an owner submits a new business.',
                'project'         => 'business',
                'trigger_type'    => 'event',
                'subject'         => 'We received {{BusinessName}} – next steps on WWD',
                'preheader'       => 'Thanks for submitting your business. Verify it to get listed.',
                'header_title'    => 'Thanks for submitting!',
                'header_subtitle' => 'We’ve received your business profile',
                'body'            => '<p><strong>Dear {{BusinessOwnerName}},</strong></p>'
                    . '<p>Thank you for submitting <strong>{{BusinessName}}</strong> to World Web Directory.</p>'
                    . '<h3 style="color:#dd3f3b;">What happens next?</h3>'
                    . '<ul><li>Verify ownership of your business with the code we email you</li><li>Upload your business logo</li><li>Our team reviews and approves your profile</li></ul>'
                    . '<p>Verified profiles with a logo are reviewed first.</p>',
                'button_text'     => 'Go to my dashboard',
                'button_url'      => '{{LoginURL}}',
                'footer_note'     => 'You’re receiving this email because you submitted a business profile on WWD.',
                'variables'       => [$owner, $business, $login],
            ],
            [
                'template_key'    => 'business_approved',
                'name'            => 'Business approved',
                'description'     => 'Sent by WWD Admin when an admin approves a business.',
                'project'         => 'admin',
                'trigger_type'    => 'event',
                'subject'         => 'Congratulations! Your WWD Business Profile Is Approved',
                'preheader'       => '{{BusinessName}} is now approved on WWD.',
                'header_title'    => 'Congratulations! 🎉',
                'header_subtitle' => 'Your business profile has been approved on WWD',
                'body'            => '<p><strong>Dear {{BusinessOwnerName}},</strong></p>'
                    . '<p>We’re excited to let you know that your submitted business profile for <strong>{{BusinessName}}</strong> has been successfully reviewed and approved by the WWD team.</p>'
                    . '<hr style="border:none; border-top:1px solid #eeeeee; margin:25px 0;">'
                    . '<h3 style="color:#dd3f3b; margin-top:0;">Complete Your Business Profile</h3>'
                    . '<p>To get the best visibility and attract more customers, please log in and update the following details:</p>'
                    . '<ul><li>Business logo</li><li>Business description</li><li>Business address</li><li>Business hours &amp; working days</li><li>Social media links</li></ul>'
                    . '<p>A complete profile builds trust, improves local SEO, and helps customers choose your business with confidence.</p>',
                'button_text'     => 'Login & Update Your Profile',
                'button_url'      => '{{LoginURL}}',
                'footer_note'     => 'You’re receiving this email because you submitted a business profile on WWD.',
                'variables'       => [$owner, $business, $login],
            ],
            [
                'template_key'    => 'business_rejected',
                'name'            => 'Business rejected',
                'description'     => 'Sent by WWD Admin when an admin rejects a business, with the reason chosen in the reject popup.',
                'project'         => 'admin',
                'trigger_type'    => 'event',
                'subject'         => 'Update on your WWD business profile: {{BusinessName}}',
                'preheader'       => 'We couldn’t approve {{BusinessName}} on WWD.',
                'header_title'    => 'Business profile not approved',
                'header_subtitle' => 'We reviewed your submission',
                'body'            => '<p><strong>Dear {{BusinessOwnerName}},</strong></p>'
                    . '<p>Thank you for submitting <strong>{{BusinessName}}</strong> to World Web Directory. Our team has reviewed your business profile, and unfortunately we can’t approve it at this time.</p>'
                    . '<p style="padding:12px 16px; background:#fdecec; border-left:4px solid #dd3f3b; border-radius:4px;"><strong>Reason:</strong> {{Reason}}</p>'
                    . '<p>If you believe this is a mistake, or you have fixed the issue, please reply to this email or contact our support team at {{SupportEmail}}. We’ll be happy to review your business again.</p>',
                'button_text'     => 'Log in to WWD Business',
                'button_url'      => '{{LoginURL}}',
                'footer_note'     => 'You’re receiving this email because you submitted a business profile on WWD.',
                'variables'       => [$owner, $business, $login,
                    ['name' => 'Reason', 'sample' => 'Website is not opening', 'description' => 'Reason chosen by the admin when rejecting (plus any note)']],
            ],
            [
                'template_key'    => 'claim_business',
                'name'            => 'Claim your approved business',
                'description'     => 'Asks the owner of an approved but unclaimed business to claim it with the email OTP.',
                'project'         => 'admin',
                'trigger_type'    => 'manual',
                'subject'         => 'Action Required: Claim Your Approved Business on WWD',
                'preheader'       => '{{BusinessName}} is approved but not claimed yet.',
                'header_title'    => 'Claim Your Business',
                'header_subtitle' => 'Your business is already approved on WWD',
                'body'            => '<p><strong>Dear {{BusinessOwnerName}},</strong></p>'
                    . '<p>Your business profile for <strong>{{BusinessName}}</strong> has been successfully reviewed and approved by the WWD team. However, the business has not yet been claimed.</p>'
                    . '<p>To manage your listing and receive customer inquiries, please verify ownership by claiming your business using the email OTP.</p>'
                    . '<h3 style="color:#dd3f3b;">Why Claim Your Business?</h3>'
                    . '<ul><li>Verify ownership of your business profile</li><li>Update business details, address, and working hours</li><li>Add your business logo and description</li><li>Manage social media and contact information</li><li>Improve visibility and customer trust</li></ul>'
                    . '<p><em>Note: You will receive a one-time password (OTP) on this email address to verify and claim your business.</em></p>',
                'button_text'     => 'Claim Your Business',
                'button_url'      => '{{ClaimURL}}',
                'footer_note'     => 'This email was sent because a business profile associated with this email is approved on WWD.',
                'variables'       => [$owner, $business, ['name' => 'ClaimURL', 'sample' => 'https://biz.worldweb-directory.com/claim-business', 'description' => 'Claim business page']],
            ],
            [
                'template_key'    => 'verification_reminder',
                'name'            => 'Business verification reminder',
                'description'     => 'Sent by the WWD Admin scheduler at 11:59 PM UTC on day 0, 1, 3, 15 after submission, then every 15 days, until the business is verified.',
                'project'         => 'admin',
                'trigger_type'    => 'scheduled',
                'subject'         => 'Verify your business to get listed on WWD',
                'preheader'       => 'Verification is needed before {{BusinessName}} can be listed.',
                'header_title'    => 'Verify your business',
                'header_subtitle' => 'One quick step to get listed on WWD',
                'body'            => '<p><strong>Dear {{BusinessOwnerName}},</strong></p>'
                    . '<p>Thank you for submitting <strong>{{BusinessName}}</strong> to World Web Directory.</p>'
                    . '<p>Your business profile is <strong>not verified yet</strong>. Verification is necessary for listing your business profile on WWD. Until it is verified, your business will not be visible to customers.</p>'
                    . '<p>It only takes a minute.</p>',
                'button_text'     => 'Verify my business',
                'button_url'      => '{{ClaimURL}}',
                'footer_note'     => 'You’re receiving this email because you submitted a business profile on WWD.',
                'variables'       => [$owner, $business, ['name' => 'ClaimURL', 'sample' => 'https://biz.worldweb-directory.com/claim-business', 'description' => 'Claim / verify business page']],
                'starts_at'       => now()->startOfDay(),
            ],
            [
                'template_key'    => 'otp_verification',
                'name'            => 'OTP code',
                'description'     => 'One-time password, e.g. when claiming a business. Send instantly.',
                'project'         => 'business',
                'trigger_type'    => 'event',
                'subject'         => 'Your WWD verification code: {{OTPCode}}',
                'preheader'       => 'Your one-time code is {{OTPCode}}.',
                'header_title'    => 'Your OTP Code',
                'header_subtitle' => '{{CurrentDate}}',
                'body'            => '<p><strong>Dear {{UserName}},</strong></p>'
                    . '<p>Use the following One-Time Password (OTP) to complete your verification:</p>'
                    . '<p style="text-align:center; font-size:32px; font-weight:bold; letter-spacing:8px; color:#dd3f3b; margin:24px 0;">{{OTPCode}}</p>'
                    . '<p>This OTP is valid for the next {{OTPValidMinutes}} minutes.</p>'
                    . '<p>If you did not request this code, please ignore this email.</p>',
                'button_text'     => null,
                'button_url'      => null,
                'footer_note'     => 'You’re receiving this email because a verification code was requested for this address on WWD.',
                'variables'       => [$user,
                    ['name' => 'OTPCode', 'sample' => '482913', 'description' => 'The one-time code'],
                    ['name' => 'OTPValidMinutes', 'sample' => '10', 'description' => 'Minutes until the code expires'],
                    ['name' => 'CurrentDate', 'sample' => '29 Oct 2026', 'description' => 'Today’s date']],
            ],
            [
                'template_key'    => 'password_reset',
                'name'            => 'Password reset',
                'description'     => 'Password reset link. Send instantly.',
                'project'         => 'all',
                'trigger_type'    => 'event',
                'subject'         => 'Reset your World Web Directory password',
                'preheader'       => 'Use the link inside to reset your password.',
                'header_title'    => 'Password Reset Request',
                'header_subtitle' => null,
                'body'            => '<p><strong>Dear {{UserName}},</strong></p>'
                    . '<p>We have sent this email because you requested a password reset on World Web Directory. Click the button below to reset it.</p>'
                    . '<p>If you did not request a password reset, please ignore this email.</p>'
                    . '<p>This link will expire in {{ResetValidHours}} hours.</p>',
                'button_text'     => 'Reset Password',
                'button_url'      => '{{ResetURL}}',
                'footer_note'     => 'You’re receiving this email because a password reset was requested for your WWD account.',
                'variables'       => [$user,
                    ['name' => 'ResetURL', 'sample' => 'https://biz.worldweb-directory.com/reset-password?token=abc123', 'description' => 'Password reset link'],
                    ['name' => 'ResetValidHours', 'sample' => '24', 'description' => 'Hours until the link expires']],
            ],
            [
                'template_key'    => 'subscription_confirmation',
                'name'            => 'Subscription confirmation',
                'description'     => 'Sent after a successful plan purchase or upgrade.',
                'project'         => 'business',
                'trigger_type'    => 'event',
                'subject'         => 'Subscription confirmed: {{PlanName}}',
                'preheader'       => 'Thank you for subscribing to {{PlanName}}.',
                'header_title'    => 'Subscription Confirmation',
                'header_subtitle' => '{{CurrentDate}}',
                'body'            => '<p><strong>Dear {{BusinessOwnerName}},</strong></p>'
                    . '<p>Thank you for subscribing. Here are your subscription details for <strong>{{BusinessName}}</strong>:</p>'
                    . '<table role="presentation" cellpadding="6" cellspacing="0" style="width:100%; border-collapse:collapse; font-size:15px;">'
                    . '<tr><td style="color:#666666;">Subscription plan</td><td><strong>{{PlanName}}</strong></td></tr>'
                    . '<tr><td style="color:#666666;">Start date</td><td>{{StartDate}}</td></tr>'
                    . '<tr><td style="color:#666666;">Billing cycle</td><td>{{BillingCycle}}</td></tr>'
                    . '<tr><td style="color:#666666;">Amount</td><td><strong>{{Amount}}</strong></td></tr>'
                    . '</table>'
                    . '<p>If you have any questions or need assistance, feel free to reach out to our support team.</p>',
                'button_text'     => 'Access Your Dashboard',
                'button_url'      => '{{LoginURL}}',
                'footer_note'     => 'You’re receiving this email because you purchased a plan on WWD.',
                'variables'       => [$owner, $business, $login,
                    ['name' => 'PlanName', 'sample' => 'Premium Growth Plan', 'description' => 'Plan name'],
                    ['name' => 'StartDate', 'sample' => '29 Oct 2026', 'description' => 'Subscription start date'],
                    ['name' => 'BillingCycle', 'sample' => 'Monthly', 'description' => 'Billing cycle'],
                    ['name' => 'Amount', 'sample' => '$9.90', 'description' => 'Amount paid'],
                    ['name' => 'CurrentDate', 'sample' => '29 Oct 2026', 'description' => 'Today’s date']],
            ],
            [
                'template_key'    => 'premium_welcome',
                'name'            => 'Welcome to Premium',
                'description'     => 'Welcome message after upgrading to the Premium Growth Plan.',
                'project'         => 'business',
                'trigger_type'    => 'event',
                'subject'         => 'You are now a Premium Member 🎉',
                'preheader'       => 'Your Premium Growth Plan is active.',
                'header_title'    => 'Congratulations!',
                'header_subtitle' => 'You are now a Premium Member',
                'body'            => '<p><strong>Hello {{BusinessOwnerName}},</strong></p>'
                    . '<p>Thank you for your payment of <strong>{{Amount}}</strong>. Your subscription is now active, and <strong>{{BusinessName}}</strong> is ready for the spotlight!</p>'
                    . '<h3 style="color:#dd3f3b;">Your Active Perks</h3>'
                    . '<ul><li>🚀 Top Placement in Your Niche</li><li>✅ Verified Business Seal</li><li>💎 Premium Featured Listing</li><li>📸 Expanded Service Showcase</li></ul>',
                'button_text'     => 'Access Your Dashboard',
                'button_url'      => '{{LoginURL}}',
                'footer_note'     => 'You received this email because you subscribed to our Premium Plan.',
                'variables'       => [$owner, $business, $login, ['name' => 'Amount', 'sample' => '$9.90', 'description' => 'Amount paid']],
            ],
            [
                'template_key'    => 'profile_action_needed',
                'name'            => 'Profile not appearing in searches',
                'description'     => 'Tells an owner their profile is hidden from searches (incomplete or inactive).',
                'project'         => 'admin',
                'trigger_type'    => 'scheduled',
                'subject'         => 'Action needed: {{BusinessName}} is not appearing in searches',
                'preheader'       => 'Update your profile to appear in client searches again.',
                'header_title'    => 'Action Needed',
                'header_subtitle' => 'Your profile is no longer appearing in client searches',
                'body'            => '<p><strong>Dear {{BusinessOwnerName}},</strong></p>'
                    . '<p>We wanted to inform you that your profile for <strong>{{BusinessName}}</strong> is no longer appearing in client searches. This might be due to one of the following reasons:</p>'
                    . '<ul><li>Your profile information is incomplete.</li><li>You haven’t updated your profile in a while.</li><li>Your account has been inactive for an extended period.</li></ul>'
                    . '<p>To make sure your profile is visible to clients, please log in and update your profile information as soon as possible.</p>',
                'button_text'     => 'Update Your Profile',
                'button_url'      => '{{LoginURL}}',
                'footer_note'     => 'You’re receiving this email because you have a business profile on WWD.',
                'variables'       => [$owner, $business, $login],
            ],
            [
                'template_key'    => 'premium_promotion',
                'name'            => 'Premium upgrade offer',
                'description'     => 'Promotional offer to upgrade to Premium. Example custom template.',
                'project'         => 'admin',
                'trigger_type'    => 'manual',
                'is_system'       => 0,
                'subject'         => 'Unlock Premium Growth for {{BusinessName}} – save 35%',
                'preheader'       => 'Limited time: Premium for {{OfferPrice}}/mo.',
                'header_title'    => 'Unlock Your Premium Growth',
                'header_subtitle' => 'Limited Time Offer',
                'body'            => '<p><strong>Hi {{BusinessOwnerName}},</strong></p>'
                    . '<p>Is your business getting the attention it deserves? Thousands of customers are searching for services in your niche right now. Don’t let your competitors take the lead.</p>'
                    . '<h3 style="color:#dd3f3b;">Why go Premium?</h3>'
                    . '<ul><li>🚀 <strong>Top Niche Placement</strong> – appear at the very top of search results, where 80% of clicks happen.</li>'
                    . '<li>✅ <strong>Verified Trust Seal</strong> – build instant credibility with a “Verified Business” badge.</li>'
                    . '<li>📈 <strong>Smart Reputation Tools</strong> – collect and showcase your best customer reviews.</li></ul>'
                    . '<p style="text-align:center; font-size:18px;">Upgrade today &amp; save 35%: <s style="color:#999999;">{{RegularPrice}}</s> <strong style="color:#dd3f3b; font-size:24px;">{{OfferPrice}}</strong>/mo</p>'
                    . '<p style="text-align:center; color:#666666; font-size:13px;">Cancel anytime. No hidden fees.</p>',
                'button_text'     => 'Claim My Premium Spot',
                'button_url'      => '{{UpgradeURL}}',
                'footer_note'     => 'You’re receiving this offer because you have a business profile on WWD.',
                'variables'       => [$owner, $business,
                    ['name' => 'RegularPrice', 'sample' => '$15.00', 'description' => 'Normal monthly price'],
                    ['name' => 'OfferPrice', 'sample' => '$9.90', 'description' => 'Offer monthly price'],
                    ['name' => 'UpgradeURL', 'sample' => 'https://biz.worldweb-directory.com/plans', 'description' => 'Upgrade / plans page']],
            ],
            [
                'template_key'    => 'listing_invite',
                'name'            => 'Business listed by WWD (claim invite)',
                'description'     => 'Sent to a business an admin listed from another directory: on the day it is added, then day 3, 10 and 30 while it is not claimed.',
                'project'         => 'admin',
                'trigger_type'    => 'scheduled',
                'subject'         => '{{BusinessName}} is now listed on World Web Directory',
                'preheader'       => 'Claim your free listing in 2 simple steps and reach more customers.',
                'header_title'    => 'Your business is listed on WWD',
                'header_subtitle' => 'Claim it free and take control of your profile',
                'body'            => '<p><strong>Hello,</strong></p>'
                    . '<p>Good news: <strong>{{BusinessName}}</strong> is now listed on World Web Directory, where customers search for businesses like yours every day.</p>'
                    . '<p>Claim your business with a few simple steps to update all your details:</p>'
                    . '<ul><li>Add your logo, photos and a description of your services</li>'
                    . '<li>Set your address, phone number and opening hours</li>'
                    . '<li>Reply to customer reviews and build trust</li>'
                    . '<li>Get more visibility and more customers</li></ul>'
                    . '<p>Claiming is free and only takes a minute: we send a one-time code to this email address to confirm you own the business.</p>'
                    . self::LISTING_LINK,
                'button_text'     => 'Claim my business',
                'button_url'      => '{{ClaimURL}}',
                'footer_note'     => 'You’re receiving this because {{BusinessName}} is listed on WWD. <a href="{{UnsubscribeURL}}">Unsubscribe</a>',
                'variables'       => [$owner, $business,
                    ['name' => 'ClaimURL', 'sample' => 'https://biz.worldweb-directory.com/claim-business', 'description' => 'Claim business page'],
                    ['name' => 'UnsubscribeURL', 'sample' => 'https://webadmin.worldweb-directory.com/unsubscribe/123', 'description' => 'Stops all reminder emails for this business'],
                    self::LISTING_URL_VARIABLE],
                'starts_at'       => now()->startOfDay(),
            ],

            // Lead triggers (notifications:lead-triggers, run by the daily cron). Benefits match WWD Business's pricing page.
            [
                'template_key'    => 'upgrade_followup',
                'name'            => 'Lead: upgrade not finished',
                'description'     => 'Sent once, a day after an owner clicked Upgrade (or cancelled at PayPal) without paying. At most every 30 days.',
                'project'         => 'admin',
                'trigger_type'    => 'scheduled',
                'subject'         => 'Still thinking about Featured for {{BusinessName}}?',
                'preheader'       => 'Nothing was charged. Here is what Featured adds to your listing.',
                'header_title'    => 'Your Featured upgrade is waiting',
                'header_subtitle' => 'Nothing was charged',
                'body'            => '<p><strong>Hi {{BusinessOwnerName}},</strong></p>'
                    . '<p>You started upgrading <strong>{{BusinessName}}</strong> to Featured but didn’t finish. No problem: nothing was charged and your listing stays on the Free plan.</p>'
                    . '<h3 style="color:#dd3f3b;">What Featured adds</h3>'
                    . '<ul><li>Priority placement in your category</li><li>A place in the homepage rotation</li><li>The verified business badge</li>'
                    . '<li>Services with links to your website</li><li>Replies to your reviews, and reporting fake ones</li><li>A website link followed by search engines</li></ul>'
                    . '<p>You can cancel any time from Plan &amp; billing. If something stopped you at checkout, just reply to this email and we’ll help.</p>',
                'button_text'     => 'Finish my upgrade',
                'button_url'      => '{{PlanURL}}?from=email_followup',
                'footer_note'     => 'You’re receiving this because you have a business on WWD. <a href="{{UnsubscribeURL}}">Unsubscribe</a>',
                'variables'       => [$owner, $business, $plan, $unsubscribe],
            ],
            [
                'template_key'    => 'featured_nudge',
                'name'            => 'Lead: active owner, see what Featured adds',
                'description'     => 'Sent to Free owners who logged in on 3 or more days in the last week. At most every 30 days.',
                'project'         => 'admin',
                'trigger_type'    => 'scheduled',
                'subject'         => 'Get more from {{BusinessName}} on WWD',
                'preheader'       => 'You’re putting work into your listing. Featured helps more customers see it.',
                'header_title'    => 'Thanks for keeping your listing up to date',
                'header_subtitle' => 'Here’s how to get it seen by more customers',
                'body'            => '<p><strong>Hi {{BusinessOwnerName}},</strong></p>'
                    . '<p>We’ve noticed you’ve been busy with <strong>{{BusinessName}}</strong> on WWD lately. A complete, up-to-date listing already helps customers choose you.</p>'
                    . '<p>If you’d like more of them to find you, Featured puts your listing first in your category and in the homepage rotation, adds the verified badge, and lets you list your services with links to your website and reply to reviews.</p>'
                    . '<p>You can compare Free and Featured on your Plan &amp; billing page, and cancel Featured any time.</p>',
                'button_text'     => 'See what Featured adds',
                'button_url'      => '{{PlanURL}}?from=email_nudge',
                'footer_note'     => 'You’re receiving this because you have a business on WWD. <a href="{{UnsubscribeURL}}">Unsubscribe</a>',
                'variables'       => [$owner, $business, $plan, $unsubscribe],
            ],
            [
                'template_key'    => 'listing_interest',
                'name'            => 'Lead: visitors on an unclaimed listing',
                'description'     => 'Sent to unclaimed listings that visitors viewed (5+ views) or clicked (website / phone) in the last 7 days. At most every 30 days.',
                'project'         => 'admin',
                'trigger_type'    => 'scheduled',
                'subject'         => 'People are looking at {{BusinessName}} on WWD',
                'preheader'       => '{{Views}} in the last {{Days}} days. Claim your listing to keep it up to date.',
                'header_title'    => 'Customers are finding you on WWD',
                'header_subtitle' => 'Claim your listing to make the most of it',
                'body'            => '<p><strong>Hello,</strong></p>'
                    . '<p>In the last {{Days}} days, the WWD listing of <strong>{{BusinessName}}</strong> had <strong>{{Views}}</strong> and <strong>{{Clicks}}</strong>.</p>'
                    . '<p>The listing isn’t claimed yet. Claim it free to check that customers see the right details:</p>'
                    . '<ul><li>Your logo, description and services</li><li>Address, phone number and opening hours</li><li>Replies to customer reviews</li></ul>'
                    . '<p>Claiming takes a minute: we send a one-time code to this email address to confirm you own the business.</p>'
                    . self::LISTING_LINK,
                'button_text'     => 'Claim my business',
                'button_url'      => '{{ClaimURL}}',
                'footer_note'     => 'You’re receiving this because {{BusinessName}} is listed on WWD. <a href="{{UnsubscribeURL}}">Unsubscribe</a>',
                'variables'       => [$owner, $business, $unsubscribe, self::LISTING_URL_VARIABLE,
                    ['name' => 'ClaimURL', 'sample' => 'https://biz.worldweb-directory.com/claim-business', 'description' => 'Claim business page'],
                    ['name' => 'Views', 'sample' => '23 profile views', 'description' => 'Profile views in the period, with the words'],
                    ['name' => 'Clicks', 'sample' => '4 website or phone clicks', 'description' => 'Website, phone and directions clicks in the period, with the words'],
                    ['name' => 'Days', 'sample' => '7', 'description' => 'Length of the period in days']],
            ],
            [
                'template_key'    => 'monthly_performance',
                'name'            => 'Lead: monthly listing report',
                'description'     => 'Sent early each month to claimed Free owners whose listing had 10 or more views the month before.',
                'project'         => 'admin',
                'trigger_type'    => 'scheduled',
                'subject'         => '{{BusinessName}} on WWD in {{Month}}: {{Views}} views',
                'preheader'       => 'Your listing’s views and clicks last month.',
                'header_title'    => 'Your listing in {{Month}}',
                'header_subtitle' => 'How customers found {{BusinessName}} on WWD',
                'body'            => '<p><strong>Hi {{BusinessOwnerName}},</strong></p>'
                    . '<p>Here’s how <strong>{{BusinessName}}</strong> did on World Web Directory in {{Month}}:</p>'
                    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0; border-collapse:collapse;"><tr>'
                    . '<td style="padding:12px; text-align:center; border:1px solid #eeeeee;"><div style="font-size:24px; font-weight:700; color:#dd3f3b;">{{Impressions}}</div><div style="font-size:12px; color:#666666;">times shown in lists</div></td>'
                    . '<td style="padding:12px; text-align:center; border:1px solid #eeeeee;"><div style="font-size:24px; font-weight:700; color:#dd3f3b;">{{Views}}</div><div style="font-size:12px; color:#666666;">profile views</div></td>'
                    . '<td style="padding:12px; text-align:center; border:1px solid #eeeeee;"><div style="font-size:24px; font-weight:700; color:#dd3f3b;">{{WebsiteClicks}}</div><div style="font-size:12px; color:#666666;">website clicks</div></td>'
                    . '<td style="padding:12px; text-align:center; border:1px solid #eeeeee;"><div style="font-size:24px; font-weight:700; color:#dd3f3b;">{{PhoneClicks}}</div><div style="font-size:12px; color:#666666;">phone / directions</div></td>'
                    . '</tr></table>'
                    . '<p>Want more customers to find you? Featured listings come first in their category, rotate on the homepage and carry the verified badge.</p>',
                'button_text'     => 'See what Featured adds',
                'button_url'      => '{{PlanURL}}?from=email_report',
                'footer_note'     => 'You’re receiving this monthly report because you have a business on WWD. <a href="{{UnsubscribeURL}}">Unsubscribe</a>',
                'variables'       => [$owner, $business, $plan, $unsubscribe,
                    ['name' => 'Month', 'sample' => 'November 2026', 'description' => 'Month of the report'],
                    ['name' => 'Impressions', 'sample' => '1,240', 'description' => 'Times shown in category, search and home lists'],
                    ['name' => 'Views', 'sample' => '86', 'description' => 'Profile views'],
                    ['name' => 'WebsiteClicks', 'sample' => '12', 'description' => 'Website clicks'],
                    ['name' => 'PhoneClicks', 'sample' => '5', 'description' => 'Phone and directions clicks']],
            ],
        ];

        foreach ($templates as $template) {
            if (DB::table('email_templates')->where('template_key', $template['template_key'])->exists()) {
                continue;
            }
            $template['variables'] = json_encode($template['variables'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            DB::table('email_templates')->insert($template + [
                'is_system'  => 1,
                'is_active'  => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
