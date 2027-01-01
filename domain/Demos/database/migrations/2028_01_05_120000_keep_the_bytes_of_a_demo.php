<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps how much disk the saved copy of each demo takes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demos', static function (Blueprint $table): void {
            $table->unsignedBigInteger('source_bytes')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('demos', static function (Blueprint $table): void {
            $table->dropColumn('source_bytes');
        });
    }
};
