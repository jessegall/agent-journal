<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_cards', function (Blueprint $table): void {
            $table->foreignUlid('id')->primary()->constrained('process_runs')->cascadeOnDelete();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->timestampTz('first_visible_at')->nullable();
            $table->string('presentation')->nullable();
            $table->unsignedInteger('revision')->default(0);
        });

        if (Schema::hasColumn('process_runs', 'conversation_inbox_id')) {
            $runs = DB::table('process_runs')
                ->join('inboxes', 'inboxes.id', '=', 'process_runs.conversation_inbox_id')
                ->select('process_runs.id', 'conversation_inbox_id', 'shown_at', 'presentation', 'presentation_revision');

            DB::table('process_cards')->insertUsing(
                ['id', 'inbox_id', 'first_visible_at', 'presentation', 'revision'],
                $runs,
            );

            Schema::table('process_runs', function (Blueprint $table): void {
                $table->dropColumn(['conversation_inbox_id', 'shown_at', 'presentation', 'presentation_revision']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('process_runs', 'conversation_inbox_id')) {
            Schema::table('process_runs', function (Blueprint $table): void {
                $table->ulid('conversation_inbox_id')->nullable();
                $table->timestampTz('shown_at')->nullable();
                $table->string('presentation')->nullable();
                $table->unsignedInteger('presentation_revision')->default(0);
            });
        }

        DB::statement(<<<'SQL'
            UPDATE process_runs
            SET conversation_inbox_id = process_cards.inbox_id,
                shown_at = process_cards.first_visible_at,
                presentation = process_cards.presentation,
                presentation_revision = process_cards.revision
            FROM process_cards
            WHERE process_runs.id = process_cards.id
            SQL);

        Schema::dropIfExists('process_cards');
    }
};
