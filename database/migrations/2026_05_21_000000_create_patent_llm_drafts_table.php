<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patent_llm_drafts', function (Blueprint $t) {
            $t->id();
            $t->string('session_id')->index();
            $t->text('idea');
            $t->string('model'); // llama|mistral|qwen
            $t->string('patent_type')->nullable();
            $t->unsignedInteger('target_pages')->default(20);
            $t->string('status')->default('processing'); // processing|completed|failed
            $t->string('task_id')->nullable();
            $t->json('patent_data')->nullable();
            $t->json('image_paths')->nullable();
            $t->json('prior_art')->nullable();
            $t->string('run_summary')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patent_llm_drafts');
    }
};
