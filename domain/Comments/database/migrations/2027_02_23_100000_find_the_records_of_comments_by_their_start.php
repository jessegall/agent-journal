<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Finds the commented records of a type by the start of their name, byte by byte whatever the collation.
     */
    public function up(): void
    {
        DB::statement('CREATE INDEX comments_record_prefix_index ON comments (record varchar_pattern_ops)');
    }
};
