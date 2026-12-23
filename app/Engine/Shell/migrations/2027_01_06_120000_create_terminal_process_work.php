<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the process starts and stops that wait for the waiter beside a terminal, each for the run whose waiter it
     * is, so a restart of the journal loses none and no other connection of the agent takes them.
     */
    public function up(): void
    {
        Schema::create('terminal_process_work', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('run_id')->index()->constrained('driver_runs')->cascadeOnDelete();
            $table->string('type', 16);
            $table->string('reference', 64);
            $table->text('payload')->nullable();

            $table->timestampTz('lent_at')->nullable();
            $table->unsignedSmallInteger('sends')->default(0);
            $table->timestampTz('created_at')->index();

            $table->unique(['type', 'reference']);
        });
    }
};
