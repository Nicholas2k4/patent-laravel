<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patent_llm_drafts', function (Blueprint $t) {
            $t->unsignedInteger('figures_count')->default(0)->after('run_summary');
            $t->index('task_id');
        });
    }

    public function down(): void
    {
        Schema::table('patent_llm_drafts', function (Blueprint $t) {
            $t->dropIndex(['task_id']);
            $t->dropColumn('figures_count');
        });
    }
};
