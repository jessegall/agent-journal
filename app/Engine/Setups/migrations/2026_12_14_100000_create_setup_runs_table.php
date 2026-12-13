<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of how far each actor came through each setup.
     */
    public function up(): void
    {
        Schema::create('setup_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('setup', 64);
            $table->string('status', 16);

            $table->unsignedSmallInteger('stage');

            $table->timestampTz('status_changed_at');
            $table->timestampTz('completed_at')->nullable();

            $table->timestampsTz();
            $table->unique(['actor_id', 'setup']);
        });
    }
};
