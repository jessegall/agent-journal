<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The links that let a guest into one chat, the text of that chat that may leave, and the lease of the address.
 */
return new #[RunsBesideOldVersion('Makes new tables the old version never reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_guest_links', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->string('inviter_actor_id', 26);
            $table->string('guest_actor_id', 26)->nullable();
            $table->char('handle', 43)->unique();
            $table->char('invite_digest', 64)->nullable();
            $table->char('session_digest', 64)->nullable();
            $table->string('role', 8)->default('read');
            $table->boolean('can_work')->default(false);
            $table->unsignedInteger('minutes');
            $table->boolean('with_earlier')->default(false);
            $table->unsignedInteger('after_number')->nullable();
            $table->unsignedInteger('generation')->default(1);
            $table->string('host');
            $table->string('door', 8);
            $table->timestampTz('join_by');
            $table->timestampTz('joined_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->unsignedSmallInteger('chat_slot');
            $table->unsignedSmallInteger('journal_slot');
            $table->timestampsTz();

            $table->index(['inbox_id', 'ended_at']);
        });

        // A link that stands, waiting or joined, takes one place in its chat and one in the journal.
        DB::statement('CREATE UNIQUE INDEX journal_guest_links_chat_place '
            .'ON journal_guest_links (inbox_id, chat_slot) WHERE ended_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX journal_guest_links_journal_place '
            .'ON journal_guest_links (journal_slot) WHERE ended_at IS NULL');

        Schema::create('journal_guest_lines', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->string('message_id', 26)->unique();
            $table->unsignedInteger('number');
            $table->string('original_message_id', 26)->index();
            $table->unsignedInteger('original_number');
            $table->string('name');
            $table->text('body');
            $table->timestampTz('sent_at');
            $table->timestampsTz();

            $table->index(['inbox_id', 'number']);
        });

        Schema::create('journal_guest_lease', static function (Blueprint $table): void {
            $table->string('id', 16)->primary();
            $table->string('host')->default('');
            $table->string('door', 8)->default('');
            $table->string('viewer_build')->default('');
            $table->timestampTz('leased_until');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_guest_lease');
        Schema::dropIfExists('journal_guest_lines');
        Schema::dropIfExists('journal_guest_links');
    }
};
