<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the folder a run's program works in, which a hook's own folder does not say once the agent went elsewhere.
 */
return new class extends Migration
{
    /**
     * Adds the folder, unknown for the runs there are.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->string('working_folder', 1024)->nullable();
        });
    }
};
