<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One message to several agents is one card in the chat of its sender. The mark of the card and the marks of what went
 * to each agent keep the id the messages have in common. A mark from before keeps none and stays as it is.
 */
return new class extends Migration
{
    private const array CHECKS = [
        'chat_marks_others_have_a_subject' => <<<'SQL'
            (type in ('agent-messages', 'work-message', 'bulk-message')) = (subject is null)
            SQL,
        'chat_marks_bulk_message_is_named' => <<<'SQL'
            (type <> 'bulk-message' or bulk_id is not null)
            and (bulk_id is null or type in ('agent-messages', 'work-message', 'bulk-message'))
            SQL,
    ];

    public function up(): void
    {
        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->string('bulk_id', 64)->nullable();
        });

        DB::statement('alter table chat_marks drop constraint chat_marks_others_have_a_subject');

        foreach (self::CHECKS as $name => $condition) {
            DB::statement("alter table chat_marks add constraint {$name} check ({$condition})");
        }

        DB::statement('create index chat_marks_bulk on chat_marks (bulk_id) where bulk_id is not null');
    }
};
