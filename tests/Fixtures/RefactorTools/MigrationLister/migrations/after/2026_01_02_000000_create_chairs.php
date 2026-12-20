<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the chairs table.
     */
    public function up(): void
    {
        Schema::create('chairs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
        });
    }
};
