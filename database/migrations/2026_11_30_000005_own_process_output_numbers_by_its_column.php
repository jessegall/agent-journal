<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // A sequence its column owns is dropped with its table, so a fresh migration of the database creates it anew.
        DB::statement('alter sequence process_output_numbers owned by process_outputs.number');
    }
};
