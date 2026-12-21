<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How full the context of an agent gets before its driver compacts it.
 */
return new class extends Migration
{
    /**
     * Adds the percent; 0 leaves it to the driver.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->unsignedSmallInteger('compact_percent')->default(0);
        });
    }
};
