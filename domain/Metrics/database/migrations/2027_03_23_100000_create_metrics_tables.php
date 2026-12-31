<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A metric is a name numbers are kept under, in a project or outside every one; a point is one number at one moment with
 * its labels, and a change keeps what a corrected point was before.
 */
return new #[RunsBesideOldVersion('It makes two new tables that only the new version uses.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('metrics', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->ulid('actor_id');
            $table->ulid('project_id')->nullable();

            $table->string('name', 80);
            $table->string('name_key', 80);
            $table->string('close_key', 80);
            $table->string('unit', 20)->nullable();
            $table->timestampTz('pruned_through', 3)->nullable();

            $table->timestampsTz();

            $table->foreign('project_id')->references('id')->on('projects')->restrictOnDelete();
            $table->unique(['project_id', 'name_key'])->nullsNotDistinct();
            $table->index(['project_id', 'close_key']);
            $table->index('actor_id');
        });

        Schema::create('metric_points', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->ulid('metric_id');
            $table->ulid('actor_id');
            $table->decimal('value', 21, 6);
            $table->timestampTz('at', 3);
            $table->smallInteger('offset_minutes');
            $table->boolean('is_entry_time');
            $table->jsonb('labels');
            $table->string('labels_key', 1000);
            $table->boolean('is_fed');
            $table->unsignedInteger('version');

            $table->timestampsTz(3);

            $table->foreign('metric_id')->references('id')->on('metrics')->cascadeOnDelete();
            $table->unique(['metric_id', 'at', 'labels_key']);
            $table->index(['metric_id', 'at', 'id']);
            $table->index('labels', null, 'gin');
        });

        // Only points a feed sent and nobody corrected may be pruned, oldest first.
        DB::statement('CREATE INDEX metric_points_fed_index ON metric_points (at, id) WHERE is_fed AND version = 1');
    }
};
