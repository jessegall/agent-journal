<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Counts every table again, as a column that changed its type has no statistics until then and is read without an index.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('analyze');
    }
};
