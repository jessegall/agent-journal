<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A mark that stood for a question stands for a record, named by its type and id.
 */
return new class extends Migration
{
    /**
     * Writes the reference of each question in its mark.
     */
    public function up(): void
    {
        DB::table('chat_marks')
            ->where('type', 'question')
            ->update([
                'type' => 'record',
                'subject' => DB::raw("'question:' || subject"),
            ]);
    }
};
