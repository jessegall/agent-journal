<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The images agents run on: the receipt a session and a run keep of the image they used, the inventory of built
 * images, one published winner per key, and the holds that keep an image from removal while it is in use.
 */
return new class extends Migration
{
    /**
     * Adds the receipts and creates the program_images and program_image_uses tables.
     */
    public function up(): void
    {
        Schema::table('agent_sessions', static function (Blueprint $table): void {
            $table->jsonb('program_image')->nullable();

            $table->unsignedInteger('version')->default(1);
        });

        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->jsonb('program_image')->nullable();
        });

        Schema::create('program_images', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('installation', 64);
            $table->string('machine', 64);
            $table->string('platform', 32);
            $table->string('content_key', 64);
            $table->string('private_tag', 255)->unique();

            $table->unsignedInteger('generation')->default(1);
            $table->string('owner_hash', 64)->nullable();
            $table->timestampTz('expires_at')->nullable();

            $table->string('state', 16);
            $table->string('image_digest', 80)->nullable();

            $table->timestampTz('last_used_at')->nullable();
            $table->timestampTz('removed_at')->nullable();

            $table->timestampsTz();

            $table->index(['state', 'expires_at']);
            $table->index(['state', 'last_used_at', 'id']);
        });

        Schema::create('program_image_uses', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('program_image_id')->constrained('program_images')->cascadeOnDelete();
            $table->string('reservation_key', 128);
            $table->timestampTz('expires_at');

            $table->timestampsTz();
            $table->unique(['program_image_id', 'reservation_key']);
            $table->index('expires_at');
        });

        DB::statement("create unique index program_images_one_winner on program_images (installation, machine, platform, content_key) where state = 'published'");
        DB::statement("create index agent_sessions_image_digest on agent_sessions ((program_image->>'imageDigest'))");
        DB::statement("create index agent_sessions_proof_digest on agent_sessions ((program_image->>'proofDigest'))");
        DB::statement("create index driver_runs_image_digest on driver_runs ((program_image->>'imageDigest')) where is_ended = false");
        DB::statement("create index driver_runs_proof_digest on driver_runs ((program_image->>'proofDigest')) where is_ended = false");
    }
};
