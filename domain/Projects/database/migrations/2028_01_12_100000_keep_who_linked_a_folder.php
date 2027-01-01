<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('Adds and fills a column the old version never reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('project_links', static function (Blueprint $table): void {
            $table->ulid('linked_by_id')->nullable();
        });

        DB::statement('update project_links set linked_by_id = projects.actor_id from projects
            where projects.id = project_links.project_id');
    }

    public function down(): void
    {
        Schema::table('project_links', static function (Blueprint $table): void {
            $table->dropColumn('linked_by_id');
        });
    }
};
