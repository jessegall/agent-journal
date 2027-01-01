<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps who the preview of a copy is for.
 */
return new #[RunsBesideOldVersion('The old version previews no copy.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_releases', static function (Blueprint $table): void {
            $table->char('previewer_actor_id', 26)->nullable();
        });
    }
};
