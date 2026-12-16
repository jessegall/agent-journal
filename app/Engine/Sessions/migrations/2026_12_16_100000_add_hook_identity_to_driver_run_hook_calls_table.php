<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the id the driver gave the call, for pairing a request with its finish, and the journal's decision on it.
     */
    public function up(): void
    {
        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->string('driver_call_id', 191)->nullable();
            $table->string('decision', 20)->nullable();

            $table->index(['driver_run_id', 'driver_call_id', 'event']);
        });
    }
};
