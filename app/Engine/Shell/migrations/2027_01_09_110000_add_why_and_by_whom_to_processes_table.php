<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process that was stopped keeps why, and who requested it.
 */
return new class extends Migration
{
    /**
     * Adds the columns.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->string('stop_reason', 20)->nullable();
            $table->string('stopper_actor_id', 64)->nullable();
        });
    }
};
