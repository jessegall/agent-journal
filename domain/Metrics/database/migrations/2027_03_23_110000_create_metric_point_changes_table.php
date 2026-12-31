<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a corrected point was before, with who corrected it.
 */
return new #[RunsBesideOldVersion('It makes a new table that only the new version uses.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('metric_point_changes', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->ulid('metric_id');
            $table->ulid('point_id');
            $table->ulid('actor_id');
            $table->decimal('value', 21, 6);
            $table->timestampTz('at', 3);
            $table->smallInteger('offset_minutes');
            $table->jsonb('labels');
            $table->unsignedInteger('version');

            $table->timestampsTz(3);

            $table->foreign('metric_id')->references('id')->on('metrics')->cascadeOnDelete();
            $table->foreign('point_id')->references('id')->on('metric_points')->cascadeOnDelete();
            $table->index('point_id');
            $table->index('metric_id');
        });
    }
};
