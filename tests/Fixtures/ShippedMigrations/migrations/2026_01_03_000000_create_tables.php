<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the tables table.
     */
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table): void {
            $table->ulid('id')->primary();
        });
    }
};
