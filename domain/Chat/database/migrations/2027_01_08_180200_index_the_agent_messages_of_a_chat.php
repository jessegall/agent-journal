<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Finds the last boxes of agent messages in a chat without reading its other marks.
     */
    public function up(): void
    {
        DB::statement("create index chat_marks_agent_messages on chat_marks (inbox_id, id) where type = 'agent-messages'");
    }

    public function down(): void
    {
        DB::statement('drop index chat_marks_agent_messages');
    }
};
