<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Shared: what business owners do on WWD Business (logins, plan page, upgrade clicks), written by
        // WWD Business and read by WWD Admin for lead signals. Visitor numbers live in business_stats_daily (WWD Listing).
        if (Schema::hasTable('business_owner_events')) {
            return;
        }
        Schema::create('business_owner_events', function (Blueprint $table) {
            $table->bigIncrements('business_owner_event_id');
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            // login, plan_view, pricing_view, upgrade_click, checkout_cancel
            $table->string('event', 30);
            // Which button or page sent the owner, e.g. header, dashboard, reviews_lock
            $table->string('source', 40)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['business_id', 'created_at']);
            $table->index(['event', 'created_at']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_owner_events');
    }
};
