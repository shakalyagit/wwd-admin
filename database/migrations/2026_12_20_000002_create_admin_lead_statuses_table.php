<?php

use Database\Seeders\EmailTemplateSeeder;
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
        // Admin-owned: what the admin did with a lead on the Leads page (contacted / not interested), one row per business
        if (!Schema::hasTable('admin_lead_statuses')) {
            Schema::create('admin_lead_statuses', function (Blueprint $table) {
                $table->bigIncrements('admin_lead_status_id');
                $table->unsignedBigInteger('business_id')->unique();
                $table->string('status', 20);
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        // Adds the four lead trigger email templates (insert-only, never overwrites admin edits)
        (new EmailTemplateSeeder())->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_lead_statuses');
    }
};
