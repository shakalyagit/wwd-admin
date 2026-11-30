<?php

/*
 * WWD Insights (articles for worldweb-directory.com/insights). Kept apart from services.php on purpose.
 * INSIGHTS_PREVIEW_KEY and INDEXNOW_KEY must have the same values in the Listing site's .env.
 */
return [

    // The public Listing site, for article links and previews (/insights/...), no trailing slash
    'site_url' => rtrim((string) env('WWD_SITE_URL', 'https://worldweb-directory.com'), '/'),

    // Shared secret for article preview links (any long random text)
    'preview_key' => env('INSIGHTS_PREVIEW_KEY'),

    // IndexNow key: letters, digits and hyphens. Tells Bing (and other IndexNow search engines) about changed articles
    'indexnow_key' => env('INDEXNOW_KEY'),

    // Publish dates are typed and shown in this time zone, and stored in UTC
    'admin_timezone' => env('WWD_ADMIN_TIMEZONE', 'Asia/Kolkata'),

];
