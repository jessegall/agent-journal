<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds PostgreSQL's own comparison of texts that are nearly the same, with which a name is found in a message.
     */
    public function up(): void
    {
        DB::statement('create extension if not exists pg_trgm');
    }

    /**
     * Removes the comparison.
     */
    public function down(): void
    {
        DB::statement('drop extension if exists pg_trgm');
    }
};
