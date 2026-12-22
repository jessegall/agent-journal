<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the benches table with one row.
     */
    public function up(): void
    {
        Schema::create('benches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
        });

        DB::table('benches')->insert(['id' => '01']);
    }
};
