<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Turns the link of each chat a new task named, made in the seconds after the task, so the chat no longer counts as
     * being about the task. A chat opened about a task that stood longer keeps its link.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update record_links
            set source_type = target_type, source_id = target_id, target_type = source_type, target_id = source_id
            from tasks
            where record_links.source_type = 'inbox'
                and record_links.target_type = 'task'
                and record_links.target_id = tasks.id
                and record_links.created_at between tasks.created_at and tasks.created_at + interval '10 seconds'
                and not exists (
                    select from record_links as other
                    where other.source_type = 'task' and other.source_id = tasks.id
                        and other.target_type = 'inbox' and other.target_id = record_links.source_id
                )
            SQL);
    }
};
