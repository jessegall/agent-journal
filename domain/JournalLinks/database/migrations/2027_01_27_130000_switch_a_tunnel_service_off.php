<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every service is on, as it was.
     */
    public function up(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->boolean('is_service_on')->default(true);
        });
    }

    /**
     * Every service is on again.
     */
    public function down(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->dropColumn('is_service_on');
        });
    }
};
