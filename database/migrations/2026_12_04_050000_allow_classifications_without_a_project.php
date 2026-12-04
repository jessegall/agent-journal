<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A program an agent working in scratch classifies belongs to no project.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shell_command_classifications', function (Blueprint $table): void {
            $table->foreignUlid('project_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('shell_command_classifications', function (Blueprint $table): void {
            $table->foreignUlid('project_id')->nullable(false)->change();
        });
    }
};
