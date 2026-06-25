<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patent_drafts', function (Blueprint $t) {
            $t->id();
            $t->string('session_id')->index();
            $t->text('idea');
            $t->text('prior_art');
            $t->string('status')->default('processing'); // processing|completed|failed
            $t->string('manus_task_id')->nullable();
            $t->json('patent_data')->nullable();
            $t->json('image_paths')->nullable();
            $t->string('credits_note')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patent_drafts');
    }
};
