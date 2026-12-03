<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE github_imports
            SET failure_output = json_build_object('lines', failure_output)
            WHERE json_typeof(failure_output) = 'array'
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            UPDATE github_imports
            SET failure_output = failure_output->'lines'
            WHERE json_typeof(failure_output) = 'object'
            SQL);
    }
};
