<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Git branch an agent works on, as its driver last told it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->string('branch', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->dropColumn('branch');
        });
    }
};
