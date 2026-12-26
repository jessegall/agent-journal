<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The checks of the table that name the type of these marks, by the name they get.
     */
    private const array CHECKS = [
        'chat_marks_work_message_is_named' => "(type = 'work-message') = (work_message_id is not null)",
        'chat_marks_others_have_a_subject' => "(type in ('agent-messages', 'work-message')) = (subject is null)",
    ];

    /**
     * Names the marks of what agents write each other about work after that work, and the setting of a chat after what
     * it lets the agents of the chat do.
     */
    public function up(): void
    {
        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->renameColumn('subagent_message_id', 'work_message_id');
        });

        Schema::table('chat_settings', static function (Blueprint $table): void {
            $table->renameColumn('lets_subagents_read_outside', 'lets_read_outside');
        });

        foreach (['chat_marks_subagent_message_is_named', 'chat_marks_others_have_a_subject'] as $name) {
            DB::statement("alter table chat_marks drop constraint {$name}");
        }

        DB::table('chat_marks')->where('type', 'subagent-message')->update(['type' => 'work-message']);

        foreach (self::CHECKS as $name => $condition) {
            DB::statement("alter table chat_marks add constraint {$name} check ({$condition})");
        }
    }
};
