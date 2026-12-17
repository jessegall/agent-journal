<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A run knows the turn it is in, and each hook call the turn it belongs to: a headless run is one turn, a terminal one
     * from a prompt until a stop it was let through.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->ulid('current_turn_id')->nullable();
        });

        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->ulid('turn_id')->nullable()->index();
        });
    }
};
