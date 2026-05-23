<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_email_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('title');
            $table->text('summary');
            $table->string('priority', 32);
            $table->string('suggested_project')->nullable();
            $table->string('suggested_team')->nullable();
            $table->decimal('confidence', 5, 4)->default(0);
            $table->json('missing_information')->nullable();
            $table->string('suggested_next_action')->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_drafts');
    }
};
