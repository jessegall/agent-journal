<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the journal measures of itself, one row for each measure and five minutes, and the alerts of what went over its
 * limit.
 */
return new class extends Migration
{
    /**
     * Makes both tables.
     */
    public function up(): void
    {
        Schema::create('health_points', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('measure', 32);
            $table->timestampTz('starts_at');

            $table->double('value');
            $table->double('peak');
            $table->double('limit');
            $table->double('total')->nullable();
            $table->double('journal_share')->nullable();

            $table->json('causes');

            $table->timestampTz('near_since')->nullable();
            $table->timestampTz('measured_at');

            $table->unique(['measure', 'starts_at']);
            $table->index('starts_at');
        });

        Schema::create('health_alerts', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('measure', 32);

            $table->timestampTz('started_at');
            $table->timestampTz('shown_at')->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->timestampTz('ignored_until')->nullable();

            $table->index(['measure', 'ended_at']);
        });
    }

    /**
     * Removes both tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_alerts');
        Schema::dropIfExists('health_points');
    }
};
