<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The demos of projects: one saved commit each, run as one closed app.
 */
return new #[RunsBesideOldVersion('Makes a new table the old version never reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('demos', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('project_id')->index();
            $table->ulid('actor_id');

            $table->string('commit', 64);
            $table->string('name');
            $table->string('file');
            $table->string('service');

            $table->unsignedInteger('port');

            $table->string('data');
            $table->string('slug')->unique();
            $table->string('host_name')->unique();
            $table->string('state');
            $table->string('step');

            $table->unsignedInteger('run_number');

            $table->string('stop_reason')->nullable();
            $table->string('failure')->nullable();

            $table->text('failure_detail')->nullable();

            $table->string('app_container_id')->nullable();
            $table->string('relay_container_id')->nullable();

            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('last_activity_at')->nullable();
            $table->timestampTz('deadline_at')->nullable()->index();

            $table->timestampsTz();
        });

        DB::statement(
            "create unique index demos_project_commit_unique on demos (project_id, commit) where state <> 'deleted'",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('demos');
    }
};
