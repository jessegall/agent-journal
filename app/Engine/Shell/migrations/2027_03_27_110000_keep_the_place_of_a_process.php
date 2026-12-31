<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process that does not run beside its agent keeps the key of its place, the line it waits in there, and when its
 * files were asked for and fixed.
 */
return new class extends Migration
{
    /**
     * Adds the columns.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->string('place')->nullable();
            $table->string('place_line')->nullable();
            $table->timestampTz('files_wanted_at')->nullable();
            $table->timestampTz('files_fixed_at')->nullable();
        });
    }
};
