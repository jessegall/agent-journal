<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The deliveries and the starts of agents in a chat go with the chat, those of the chats deleted before this one too.
 */
return new class extends Migration
{
    /**
     * The tables whose rows belong to one chat.
     */
    private const array TABLES = ['turn_deliveries', 'agent_starts'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            $isInChat = static fn (Builder $chat): Builder => $chat->from('inboxes')
                ->whereColumn('inboxes.id', "{$name}.inbox_id");

            DB::table($name)->whereNotExists($isInChat)->delete();

            Schema::table($name, static function (Blueprint $table): void {
                $table->char('inbox_id', 26)->change();

                $table->foreign('inbox_id')->references('id')->on('inboxes')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->dropForeign(['inbox_id']);

                $table->string('inbox_id', 64)->change();
            });
        }
    }
};
