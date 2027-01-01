<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the playing file of a copy, whether its maker saw it play, and whether a link lets visitors play it.
 */
return new #[RunsBesideOldVersion('The old version writes no playing file, so its copies cannot be played.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_releases', static function (Blueprint $table): void {
            $table->unsignedInteger('play_length')->nullable();
            $table->char('play_digest', 64)->nullable();
            $table->unsignedInteger('safe_play_number')->default(1);
            $table->char('preview_digest', 64)->nullable();
            $table->timestampTz('preview_ends_at')->nullable();
            $table->timestampTz('previewed_at')->nullable();
        });

        Schema::table('artifact_links', static function (Blueprint $table): void {
            $table->boolean('plays')->default(false);
        });

        Schema::table('artifact_link_lease', static function (Blueprint $table): void {
            $table->unsignedInteger('oldest_safe_play')->default(1);
        });
    }
};
