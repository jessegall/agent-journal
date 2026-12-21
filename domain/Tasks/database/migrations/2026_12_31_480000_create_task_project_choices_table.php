<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->unsignedInteger('project_changes')->default(0);
        });

        Schema::create('task_project_choices', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->json('task_changes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_project_choices');

        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropColumn('project_changes');
        });
    }
};
