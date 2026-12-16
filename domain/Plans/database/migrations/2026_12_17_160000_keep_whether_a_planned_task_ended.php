<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps on each planned task whether it ended, as Tasks reports it.
     */
    public function up(): void
    {
        Schema::table('plan_phase_tasks', function (Blueprint $table): void {
            $table->boolean('is_ended')->default(false);
        });
    }
};
