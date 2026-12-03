<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A task belongs to its project alone: the environment it was made through goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', $this->dropEnvironment(...));
    }

    /**
     * Environments are not made again: nothing reads them any more.
     */
    public function down(): void {}

    private function dropEnvironment(Blueprint $table): void
    {
        $table->dropForeign(['environment_id', 'project_id']);
        $table->dropColumn('environment_id');
    }
};
