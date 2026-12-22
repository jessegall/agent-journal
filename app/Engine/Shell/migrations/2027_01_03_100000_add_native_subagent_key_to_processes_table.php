<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps the native child of its agent that started it; none for one the agent started itself.
 */
return new class extends Migration
{
    /**
     * Adds the column.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->string('native_subagent_key', 64)->nullable();
        });
    }
};
