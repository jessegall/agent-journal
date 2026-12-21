<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Finds the mark of a tool call by its id without reading every mark.
 */
return new class extends Migration
{
    /**
     * Adds a partial index on the marks that belong to a tool call.
     */
    public function up(): void
    {
        DB::statement('create index chat_marks_tool_call_id_index on chat_marks (tool_call_id) where tool_call_id is not null');
    }
};
