<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps where the secret of a link is sealed, so the link can be shown again to who may share the artifact.
 */
return new #[RunsBesideOldVersion('Adds an empty column, and an index on a short table.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_links', static function (Blueprint $table): void {
            $table->string('secret_reference')->nullable();
        });

        DB::unprepared(<<<'SQL'
            CREATE INDEX artifact_links_sealed_ended
                ON public.artifact_links (artifact_id) WHERE secret_reference IS NOT NULL AND ended_at IS NOT NULL;
            SQL);
    }
};
