<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inquiry_ownership_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $table->string('action', 32);
            // Snapshot names so a renamed or retired account still has a readable history.
            foreach (['actor', 'previous', 'next'] as $party) {
                $table->unsignedBigInteger($party.'_id')->nullable();
                $table->string($party.'_name')->nullable();
            }
            $table->timestamp('created_at');
            $table->index(['inquiry_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_ownership_events');
    }
};
