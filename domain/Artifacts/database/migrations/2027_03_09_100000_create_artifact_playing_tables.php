<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The playing file of a version, and the tickets that open it once each.
 */
return new #[RunsBesideOldVersion('It makes two new tables that only the new version uses.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('artifact_playings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('version_id')->unique()->constrained('artifact_versions')->cascadeOnDelete();
            $table->string('state', 16);
            $table->char('rules', 64)->nullable();
            $table->char('file_digest', 64)->nullable()->index();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('reason', 32)->nullable();
            $table->ulid('claim_id')->nullable();
            $table->timestampTz('claimed_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('artifact_play_tickets', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->char('digest', 64)->unique();
            $table->foreignUlid('playing_id')->constrained('artifact_playings')->cascadeOnDelete();
            $table->string('type', 8);
            $table->string('journal_origin');
            $table->string('door_origin');
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }
};
