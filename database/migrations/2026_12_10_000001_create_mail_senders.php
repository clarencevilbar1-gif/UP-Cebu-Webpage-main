<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_senders', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('email');
            $table->text('password');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_senders');
    }
};
