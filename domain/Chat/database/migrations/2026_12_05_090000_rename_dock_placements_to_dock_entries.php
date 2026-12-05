<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * A record docked in a chat is a dock entry.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('dock_placements', 'dock_entries');
    }
};
