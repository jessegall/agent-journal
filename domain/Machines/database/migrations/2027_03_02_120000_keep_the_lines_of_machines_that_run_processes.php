<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the lines for Runs processes in a table of their own, and on each machine what that right needs. Every new
 * column may be empty or has a value of its own, so the release before can still write a row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_offers', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->constrained('actors')->cascadeOnDelete();
            $table->foreignUlid('machine_id')->nullable()->constrained('machines')->cascadeOnDelete();
            $table->char('code_digest', 64)->unique();
            $table->timestampTz('code_expires_at');
            $table->text('script');
            $table->string('program_version', 40);
            $table->string('address');
            $table->string('pin', 120)->nullable();

            $table->char('key_digest', 64)->nullable();
            $table->string('name', 60)->nullable();
            $table->unsignedInteger('places')->nullable();
            $table->unsignedBigInteger('memory_bytes')->nullable();
            $table->unsignedBigInteger('disk_bytes')->nullable();
            $table->string('door', 8)->nullable();
            $table->string('caller', 45)->nullable();
            $table->timestampTz('requested_at')->nullable();
            $table->timestampTz('settled_at')->nullable();

            $table->timestampsTz();

            $table->index(['actor_id', 'code_expires_at']);
            $table->index('code_expires_at');
            $table->index('machine_id');
        });

        Schema::table('machines', static function (Blueprint $table): void {
            $table->char('process_key_digest', 64)->nullable()->unique();
            $table->ulid('process_meeting_id')->nullable();
            $table->timestampTz('process_allowed_at')->nullable();
            $table->unsignedInteger('allowed_places')->nullable();
            $table->unsignedBigInteger('allowed_memory_bytes')->nullable();
            $table->unsignedBigInteger('allowed_disk_bytes')->nullable();
            $table->timestampTz('connected_at')->nullable();
            $table->string('connected_from', 45)->nullable();
            $table->string('connected_door', 8)->nullable();
            $table->timestampTz('gone_at')->nullable();
            $table->timestampTz('twice_at')->nullable();
            $table->string('program_version', 40)->nullable();
            $table->unsignedInteger('protocol')->nullable();
            $table->string('system', 20)->nullable();
            $table->string('docker', 10)->nullable();
            $table->string('update_refused', 200)->nullable();
            $table->unsignedBigInteger('events_from')->default(0);
        });

        Schema::table('machine_keys', static function (Blueprint $table): void {
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestampTz('service_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('machine_keys', static function (Blueprint $table): void {
            $table->dropColumn(['revision', 'service_seen_at']);
        });

        Schema::table('machines', static function (Blueprint $table): void {
            $table->dropColumn([
                'process_key_digest', 'process_meeting_id', 'process_allowed_at', 'allowed_places',
                'allowed_memory_bytes', 'allowed_disk_bytes', 'connected_at', 'connected_from', 'connected_door',
                'gone_at', 'twice_at', 'program_version', 'protocol', 'system', 'docker', 'update_refused',
                'events_from',
            ]);
        });

        Schema::dropIfExists('machine_offers');
    }
};
