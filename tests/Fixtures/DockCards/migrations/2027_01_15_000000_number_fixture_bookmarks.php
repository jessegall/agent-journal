<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives bookmarks numbers so a message can mention them by number.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE fixture_bookmarks ADD COLUMN number bigserial UNIQUE');
    }
};
