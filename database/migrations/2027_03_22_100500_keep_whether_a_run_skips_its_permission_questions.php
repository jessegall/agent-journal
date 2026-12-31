<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->boolean('skips_permissions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->dropColumn('skips_permissions');
        });
    }
};
