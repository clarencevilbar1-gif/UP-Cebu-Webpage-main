<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inquiry_schedule_changes', function (Blueprint $table) {
            $table->string('kind', 24)->default('time');
            $table->string('original_terms', 500)->nullable();
            $table->string('proposed_terms', 500)->nullable();
            $table->dateTime('original_slot')->nullable()->change();
            $table->dateTime('proposed_slot')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('inquiry_schedule_changes')->where('kind', '!=', 'time')->exists()) {
            throw new RuntimeException('Booking terms are in use. Preserve these records before rolling back.');
        }
        Schema::table('inquiry_schedule_changes', function (Blueprint $table) {
            $table->dateTime('original_slot')->nullable(false)->change();
            $table->dateTime('proposed_slot')->nullable(false)->change();
            $table->dropColumn(['kind', 'original_terms', 'proposed_terms']);
        });
    }
};
