<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who joined a chat as a guest, kept after the visit ended.
 */
return new #[RunsBesideOldVersion('A new table, column and index that only the new version reads.')] class extends Migration
{
    /**
     * An index made while others write cannot stand inside a transaction.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('journal_guests', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->string('actor_id', 26)->unique();
            $table->string('name');
            $table->timestampsTz();
        });

        Schema::table('journal_guest_links', static function (Blueprint $table): void {
            $table->uuid('operation_id')->nullable();
        });

        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS journal_guest_links_end '
            .'ON journal_guest_links (ends_at) WHERE ended_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS journal_guest_links_end');

        Schema::table('journal_guest_links', static function (Blueprint $table): void {
            $table->dropColumn('operation_id');
        });

        Schema::dropIfExists('journal_guests');
    }
};
