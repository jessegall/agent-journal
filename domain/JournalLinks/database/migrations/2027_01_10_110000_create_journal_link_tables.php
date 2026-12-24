<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The chats shared with other journals, the invites that open one, and who takes part from there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_links', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->nullable()->unique()->constrained('inboxes')->nullOnDelete();
            $table->foreignUlid('actor_id')->constrained('actors');

            $table->string('role', 8);
            $table->string('state', 8);
            $table->string('journal_name', 60);

            $table->string('address')->nullable();
            $table->string('host_link_id', 26)->nullable();
            $table->char('key_digest', 64)->nullable();
            $table->string('key_reference')->nullable();
            $table->char('code_digest', 64)->nullable();
            $table->jsonb('known_kinds');

            $table->unsignedBigInteger('last_number')->default(0);
            $table->unsignedBigInteger('delivered_number')->default(0);
            $table->unsignedBigInteger('received_number')->default(0);
            $table->unsignedInteger('failed_tries')->default(0);
            $table->boolean('may_work')->default(false);

            $table->timestampTz('heard_at')->nullable();
            $table->timestampsTz();

            $table->unique(['actor_id', 'code_digest']);
        });

        Schema::create('journal_invites', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->constrained('actors');
            $table->foreignUlid('journal_link_id')->nullable()->constrained('journal_links');

            $table->string('label', 120);
            $table->char('code_digest', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('withdrawn_at')->nullable();
            $table->timestampsTz();

            $table->index(['actor_id', 'expires_at']);
        });

        Schema::create('remote_members', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->unique()->constrained('actors');
            $table->foreignUlid('journal_link_id')->constrained('journal_links');

            $table->string('remote_id', 26);
            $table->string('name', 60);
            $table->string('kind', 8);
            $table->timestampTz('left_at')->nullable();
            $table->timestampsTz();

            $table->unique(['journal_link_id', 'remote_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remote_members');
        Schema::dropIfExists('journal_invites');
        Schema::dropIfExists('journal_links');
    }
};
