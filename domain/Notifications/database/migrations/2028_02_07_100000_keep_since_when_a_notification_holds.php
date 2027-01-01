<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps since when the subject of a notification holds, so a page writes that time in the clock of its viewer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', static function (Blueprint $table): void {
            $table->timestamp('since')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', static function (Blueprint $table): void {
            $table->dropColumn('since');
        });
    }
};
