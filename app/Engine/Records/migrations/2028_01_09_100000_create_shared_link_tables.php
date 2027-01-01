<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The one public link of each shared record, and the frozen copies a person reviews and a link shows. A record is named
 * by its type and id, so no foreign key follows it. All times are in UTC.
 */
return new #[RunsBesideOldVersion('Makes two new tables the old version never reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_copies', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('record_type', 32);
            $table->string('record_id', 26);
            $table->string('owner_actor_id', 64)->index();
            $table->char('source_fingerprint', 64);
            $table->string('origin', 255);
            $table->string('door', 16);
            $table->string('writer_rules', 64);
            $table->unsignedInteger('safety_number');
            $table->char('manifest_hash', 64);
            $table->unsignedBigInteger('bytes');
            $table->char('digest', 64)->index();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('remove_after')->nullable()->index();
            $table->timestampsTz();

            $table->unique(['id', 'record_type', 'record_id']);
            $table->index(['record_type', 'record_id']);
        });

        Schema::create('shared_links', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('record_type', 32);
            $table->string('record_id', 26);
            $table->string('issuer_actor_id', 64)->index();
            $table->unsignedBigInteger('generation');
            $table->ulid('copy_id')->nullable()->index();
            $table->char('key_digest', 64)->nullable()->unique();
            $table->string('key_reference')->nullable();
            $table->char('password_digest', 64)->nullable();
            $table->boolean('never_ends');
            $table->timestampTz('expires_at')->nullable()->index();
            $table->uuid('operation_id');
            $table->char('operation_digest', 64);
            $table->jsonb('receipt');
            $table->timestampTz('issued_at');
            $table->timestampTz('ended_at')->nullable();
            $table->string('end_reason', 24)->nullable();
            $table->timestampsTz();

            $table->unique(['record_type', 'record_id']);
            $table->foreign(['copy_id', 'record_type', 'record_id'])
                ->references(['id', 'record_type', 'record_id'])->on('shared_copies');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.shared_links
                ADD CONSTRAINT shared_links_end CHECK (never_ends = (expires_at IS NULL));
            CREATE INDEX shared_links_sealed ON public.shared_links (id)
                WHERE key_reference IS NOT NULL AND ended_at IS NOT NULL;
            SQL);
    }
};
