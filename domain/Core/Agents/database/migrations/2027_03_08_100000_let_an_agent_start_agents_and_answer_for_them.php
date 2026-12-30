<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->boolean('starts_agents')->default(true);
            $table->boolean('answers_child_questions')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->dropColumn(['starts_agents', 'answers_child_questions']);
        });
    }
};
