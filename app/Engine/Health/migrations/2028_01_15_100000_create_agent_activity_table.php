<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How many commands each agent started in the last minutes, one row for each owner, machine and agent.
 */
return new #[RunsBesideOldVersion('A new table, which the installed version neither reads nor writes.')] class extends Migration
{
    /**
     * Makes the table.
     */
    public function up(): void
    {
        Schema::create('agent_activity', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->ulid('owner_id')->nullable();
            $table->ulid('machine_id')->nullable();
            $table->ulid('actor_id');

            $table->json('intervals');

            $table->timestampTz('updated_at');

            $table->unique(['owner_id', 'machine_id', 'actor_id'])->nullsNotDistinct();
            $table->index('updated_at');
            $table->index('machine_id');
        });
    }

    /**
     * Removes the table.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_activity');
    }
};
