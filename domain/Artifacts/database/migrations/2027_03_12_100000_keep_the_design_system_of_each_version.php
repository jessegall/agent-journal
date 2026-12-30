<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The version of the design system each version of an artifact was drawn with, taken from its artifact for those there
 * are.
 */
return new #[RunsBesideOldVersion('It adds columns that may be empty, and fills them for the few versions there are.')]
class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_versions', function (Blueprint $table): void {
            $table->foreignUlid('system_artifact_id')->nullable()->constrained('artifacts')->nullOnDelete();
            $table->unsignedInteger('system_version')->nullable();

            $table->index(['system_artifact_id', 'system_version']);
        });

        DB::statement('update artifact_versions set
            system_artifact_id = (select system_artifact_id from artifacts where artifacts.id = artifact_id),
            system_version = (select system_version from artifacts where artifacts.id = artifact_id)
            where artifact_id in (select id from artifacts where system_artifact_id is not null)');
    }
};
