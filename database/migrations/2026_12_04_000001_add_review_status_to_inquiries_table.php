<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The Director's review verdict (Reviewed / Needs revision) now lives in its own
     * column, so it no longer overwrites the inquiry status. Only the Admin changes
     * the status (Pending / Approved / Declined).
     */
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('review_status', 20)->nullable()->after('director_comments');
        });

        // Move old Director verdicts out of the inquiry status; those inquiries are still waiting for the Admin
        DB::table('inquiries')->where('status', 'reviewed')->update(['review_status' => 'reviewed', 'status' => 'pending']);
        DB::table('inquiries')->where('status', 'rejected')->update(['review_status' => 'needs_revision', 'status' => 'pending']);
        DB::table('inquiries')->where('status', 'in_review')->update(['status' => 'pending']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('inquiries')->where('status', 'pending')->where('review_status', 'reviewed')->update(['status' => 'reviewed']);
        DB::table('inquiries')->where('status', 'pending')->where('review_status', 'needs_revision')->update(['status' => 'rejected']);

        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn('review_status');
        });
    }
};