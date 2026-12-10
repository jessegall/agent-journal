<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A terminal session runs in a folder linked from a host machine, under the terminal name its launcher picked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->ulid('host_machine_folder_id')->nullable()->index();
            $table->string('terminal_name', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->dropColumn(['host_machine_folder_id', 'terminal_name']);
        });
    }
};
