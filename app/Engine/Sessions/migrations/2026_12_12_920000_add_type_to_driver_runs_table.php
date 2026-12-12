<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a run is one turn of an agent or a program open in a terminal of the user.
 */
return new class extends Migration
{
    /**
     * Adds the column; every run until now counts as a turn.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->string('type', 20)->default('turn');
        });
    }
};
