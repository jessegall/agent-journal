<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ties the marks, dock cards and pins of a chat to it, so they go when it is deleted, and deletes those of chats that
 * are gone.
 */
return new class extends Migration
{
    /**
     * The tables whose rows belong to one chat.
     */
    private const array TABLES = ['chat_marks', 'chat_dock_items', 'chat_pins'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            $isInChat = static fn (Builder $chat): Builder => $chat->from('inboxes')
                ->whereColumn('inboxes.id', "{$name}.inbox_id");

            DB::table($name)->whereNotExists($isInChat)->delete();
        }

        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->char('inbox_id', 26)->change();
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->foreign('inbox_id')->references('id')->on('inboxes')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->dropForeign(['inbox_id']);
            });
        }

        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->string('inbox_id', 26)->change();
        });
    }
};
