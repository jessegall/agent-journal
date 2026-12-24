<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gives every process that only waited the name of its type now.
     */
    public function up(): void
    {
        DB::table('processes')->where('type', 'wait')->update(['type' => 'monitor']);
    }
};
