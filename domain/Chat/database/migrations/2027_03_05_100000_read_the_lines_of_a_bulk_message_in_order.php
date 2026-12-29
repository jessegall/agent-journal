<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lets the lines of a message to several agents be read by that message and in their order from one index.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('create index chat_marks_bulk_lines on chat_marks (bulk_id, id) where bulk_id is not null');
        DB::statement('drop index chat_marks_bulk');
    }

    public function down(): void
    {
        DB::statement('create index chat_marks_bulk on chat_marks (bulk_id) where bulk_id is not null');
        DB::statement('drop index chat_marks_bulk_lines');
    }
};
