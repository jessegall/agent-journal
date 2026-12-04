<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A chat mark's icon keeps the normal colour and only a failure is red, so the marks already saved lose their colour.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE chat_activity_marks
            SET snapshot = jsonb_set(snapshot, '{tone}', '"neutral"')
            WHERE snapshot IS NOT NULL AND snapshot->>'tone' <> 'danger'
            SQL);
    }
};
