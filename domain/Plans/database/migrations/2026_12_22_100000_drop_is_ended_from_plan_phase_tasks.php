<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the copy of whether a planned task ended: a plan reads its tasks as they are now from Tasks.
     */
    public function up(): void
    {
        Schema::table('plan_phase_tasks', function (Blueprint $table): void {
            $table->dropColumn('is_ended');
        });
    }
};
