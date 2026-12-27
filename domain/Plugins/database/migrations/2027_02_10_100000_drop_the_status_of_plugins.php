<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the status, which was the same for every plugin.
     */
    public function up(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->dropColumn('status');
        });
    }

    /**
     * Gives every plugin the same status again.
     */
    public function down(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->string('status', 16)->default('installed');
        });
    }
};
