<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_answer_notices', function (Blueprint $table) {
            $table->timestampTz('read_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('question_answer_notices', function (Blueprint $table) {
            $table->dropColumn('read_at');
        });
    }
};
