<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who still has to read a message: one row per member, gone once the member read it. What waits for an agent is found in
 * those few rows, where every message of all its inboxes was held against everything it ever read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('awaited_readers', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained('messages')->cascadeOnDelete();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->string('actor_id', 64);
            $table->timestampTz('created_at');
            $table->unique(['message_id', 'actor_id']);
            $table->index(['actor_id', 'inbox_id']);
            $table->index('inbox_id');
        });

        $unread = DB::table('messages')
            ->join('inbox_members', 'inbox_members.inbox_id', '=', 'messages.inbox_id')
            ->whereColumn('inbox_members.actor_id', '!=', 'messages.actor_id')
            ->whereRaw("date_trunc('second', inbox_members.created_at) <= messages.created_at")
            ->whereNotExists(DB::table('message_readers')
                ->whereColumn('message_readers.message_id', 'messages.id')
                ->whereColumn('message_readers.actor_id', 'inbox_members.actor_id'))
            ->select(['messages.id as message_id', 'messages.inbox_id', 'inbox_members.actor_id', 'messages.created_at']);

        $columns = ['id', 'message_id', 'inbox_id', 'actor_id', 'created_at'];

        // An id only has to differ from the others, so each row gets its number as one.
        DB::table('awaited_readers')->insertUsing($columns, DB::query()
            ->fromSub($unread, 'unread')
            ->selectRaw("lpad(to_hex(row_number() over ()), 26, '0'), message_id, inbox_id, actor_id, created_at"));
    }
};
