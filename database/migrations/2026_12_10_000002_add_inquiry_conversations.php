<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('conversation_state')->default('needs_response')->index();
        });
        DB::table('inquiries')->whereIn('status', ['archived', 'resolved'])->update(['conversation_state' => 'resolved']);
        Schema::create('inquiry_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('direction', 10);
            $table->string('delivery', 20);
            $table->uuid('request_key')->nullable()->unique();
            $table->string('reply_token', 32)->nullable()->unique();
            $table->string('source_key', 64)->nullable()->unique();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_messages');
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn('conversation_state');
        });
    }
};
