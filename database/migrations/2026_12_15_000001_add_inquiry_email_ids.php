<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('receipt_message_id')->nullable();
        });
        Schema::table('inquiry_messages', function (Blueprint $table) {
            $table->string('email_message_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inquiry_messages', fn (Blueprint $table) => $table->dropColumn('email_message_id'));
        Schema::table('inquiries', fn (Blueprint $table) => $table->dropColumn('receipt_message_id'));
    }
};
