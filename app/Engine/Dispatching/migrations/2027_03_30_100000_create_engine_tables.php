<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which engine of an installation may publish, and what each dispatcher has to signal: one row for each, never a row for
 * each piece of work.
 */
return new #[RunsBesideOldVersion('Makes two tables the old version never reads.')] class extends Migration
{
    /**
     * Makes both tables.
     */
    public function up(): void
    {
        Schema::create('engine_owners', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('installation', 64)->unique();
            $table->string('instance', 64);

            $table->unsignedBigInteger('generation');
            $table->unsignedBigInteger('round')->default(0);

            $table->string('mode', 16);
            $table->timestampTz('progressed_at', precision: 6);
        });

        Schema::create('dispatcher_statuses', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('installation', 64);
            $table->string('key', 100);

            $table->boolean('enabled')->default(true);

            $table->unsignedBigInteger('revision')->default(0);
            $table->unsignedInteger('places')->default(0);

            $table->unsignedBigInteger('person_revision')->default(0);
            $table->unsignedBigInteger('other_revision')->default(0);
            $table->unsignedBigInteger('settled_person_revision')->default(0);
            $table->unsignedBigInteger('settled_other_revision')->default(0);

            $table->timestampTz('due_at', precision: 6)->nullable();

            $table->unsignedBigInteger('last_offer')->default(0);
            $table->unsignedBigInteger('outstanding')->nullable();
            $table->unsignedBigInteger('offer_generation')->nullable();

            $table->timestampTz('expires_at', precision: 6)->nullable();
            $table->bigInteger('served_round')->nullable();

            $table->unsignedBigInteger('given')->default(0);
            $table->unsignedBigInteger('taken')->default(0);
            $table->unsignedInteger('failures')->default(0);

            $table->timestampTz('retry_at', precision: 6)->nullable();
            $table->string('last_failure', 32)->nullable();

            $table->timestampTz('last_signal_at', precision: 6)->nullable();
            $table->timestampTz('last_taken_at', precision: 6)->nullable();

            $table->unique(['installation', 'key']);
        });
    }

    /**
     * Removes both tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispatcher_statuses');
        Schema::dropIfExists('engine_owners');
    }
};
