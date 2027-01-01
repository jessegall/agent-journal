<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Finds the saved conversations whose image has no seal.
 */
return new #[RunsBesideOldVersion('Makes one index online.')] class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        DB::statement(
            'create index concurrently agent_sessions_unsealed_image on agent_sessions (id) where driver_image is not null'
            ." and driver_image->>'selectionDigest' is not null and driver_image->>'sealDigest' is null",
        );
    }

    public function down(): void
    {
        DB::statement('drop index if exists agent_sessions_unsealed_image');
    }
};
