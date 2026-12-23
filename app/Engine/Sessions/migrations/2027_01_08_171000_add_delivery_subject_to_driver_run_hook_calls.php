<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the subject a tool actually delivered to.
     */
    public function up(): void
    {
        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->string('delivery_subject')->nullable();
        });
    }

    /**
     * Removes the recorded delivery subject.
     */
    public function down(): void
    {
        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->dropColumn('delivery_subject');
        });
    }
};
