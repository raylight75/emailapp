<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incoming_emails', function (Blueprint $table) {
            $table->id();
            $table->string('external_message_id')->nullable()->unique();
            $table->string('from_email');
            $table->string('subject');
            $table->text('body');
            $table->string('hash', 64)->unique();
            $table->string('status', 32)->default('received');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_emails');
    }
};
