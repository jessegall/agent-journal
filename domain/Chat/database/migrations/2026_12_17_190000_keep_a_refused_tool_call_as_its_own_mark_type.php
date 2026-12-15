<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gives the marks of refused tool calls, known so far by their detail's English word, the type of a refusal.
     */
    public function up(): void
    {
        DB::statement("update chat_marks set type = 'refused' where details::jsonb @> '[{\"label\": \"Refused\"}]'::jsonb");
    }
};
