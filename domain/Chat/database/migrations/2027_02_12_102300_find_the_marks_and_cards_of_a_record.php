<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds the indexes by which the marks and the open cards of a record are found in every chat at once.
     */
    public function up(): void
    {
        DB::statement("create index chat_marks_record_index on chat_marks (subject) where type = 'record'");
        DB::statement('create index chat_dock_items_open_record_index on chat_dock_items (record) where closed_at is null');
    }
};
