<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The subject of a mark was an inbox for a box of agent messages, and a message for one of a subagent. Each gets a
 * column of its own, and the database refuses a mark that holds what is not of its type.
 */
return new class extends Migration
{
    private const array CHECKS = [
        'chat_marks_box_has_its_inbox' => "(type = 'agent-messages') = (boxed_inbox_id is not null)",
        'chat_marks_box_has_its_start' => '(boxed_inbox_id is null) = (boxed_from is null)',
        'chat_marks_subagent_message_is_named' => "(type = 'subagent-message') = (subagent_message_id is not null)",
        'chat_marks_agent_change_is_kept' => "(type = 'agent-change') = (agent_change is not null)",
        'chat_marks_others_have_a_subject' => "(type in ('agent-messages', 'subagent-message')) = (subject is null)",
    ];

    public function up(): void
    {
        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->string('subject', 200)->nullable()->change();
            $table->string('boxed_inbox_id', 26)->nullable();
            $table->string('boxed_from', 80)->nullable();
            $table->string('subagent_message_id', 26)->nullable();
        });

        DB::statement(<<<'SQL'
            update chat_marks
            set boxed_inbox_id = subject, boxed_from = split_part(occurrence, '/', 2), subject = null
            where type = 'agent-messages'
            SQL);

        DB::statement(<<<'SQL'
            update chat_marks set subagent_message_id = subject, subject = null where type = 'subagent-message'
            SQL);

        foreach (self::CHECKS as $name => $condition) {
            DB::statement("alter table chat_marks add constraint {$name} check ({$condition})");
        }

        DB::statement(<<<'SQL'
            create index chat_marks_boxed_inbox on chat_marks (boxed_inbox_id, id) where boxed_inbox_id is not null
            SQL);

        DB::statement(<<<'SQL'
            create index chat_marks_subagent_message on chat_marks (subagent_message_id)
            where subagent_message_id is not null
            SQL);
    }

    public function down(): void
    {
        foreach (array_keys(self::CHECKS) as $name) {
            DB::statement("alter table chat_marks drop constraint {$name}");
        }

        DB::statement(<<<'SQL'
            update chat_marks set subject = coalesce(boxed_inbox_id, subagent_message_id) where subject is null
            SQL);

        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->dropColumn(['boxed_inbox_id', 'boxed_from', 'subagent_message_id']);
            $table->string('subject', 200)->nullable(false)->change();
        });
    }
};
