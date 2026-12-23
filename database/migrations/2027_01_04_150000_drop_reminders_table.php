<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the reminders with their number sequence, and the links that led to one.
     */
    public function up(): void
    {
        DB::table('record_links')->where('source_type', 'reminder')->orWhere('target_type', 'reminder')->delete();

        Schema::drop('reminders');
    }
};
