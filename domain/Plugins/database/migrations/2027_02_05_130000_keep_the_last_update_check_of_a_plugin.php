<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the plugin's last update check through requests and queue restarts.
     */
    public function up(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->json('update_check')->nullable();
        });
    }

    /**
     * Removes the stored update check.
     */
    public function down(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->dropColumn('update_check');
        });
    }
};
