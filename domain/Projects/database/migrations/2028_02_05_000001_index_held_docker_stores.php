<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Indexes the Docker stores a container holds, for the round that stops the idle ones a page at a time.
 */
return new #[RunsBesideOldVersion('An index that only the new version reads by.')] class extends Migration
{
    /**
     * An index made while others write cannot stand inside a transaction.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS project_docker_stores_held '
            .'ON project_docker_stores (id) WHERE writer_id IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS project_docker_stores_held');
    }
};
