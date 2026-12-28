<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the memories of an agent, which it reads at each start and weighs before each compaction.
     */
    public function up(): void
    {
        Schema::table('memories', static function (Blueprint $table): void {
            $table->index(['actor_id', 'status']);
        });
    }
};
