<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Records who wrote the internal staff note and when ("posted by" label).
     */
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->foreignId('notes_by')->nullable()->constrained('admins')->nullOnDelete()->after('admin_notes');
            $table->timestamp('notes_at')->nullable()->after('notes_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropForeign(['notes_by']);
            $table->dropColumn(['notes_by', 'notes_at']);
        });
    }
};