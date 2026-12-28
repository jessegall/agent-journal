<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the open questions of an agent, asked for each time the work of the agents it started is shown.
     */
    public function up(): void
    {
        Schema::table('questions', static function (Blueprint $table): void {
            $table->index(['actor_id', 'status']);
        });
    }
};
