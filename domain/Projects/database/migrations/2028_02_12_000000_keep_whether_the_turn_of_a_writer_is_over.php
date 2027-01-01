<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps of each lock on a folder whether the turn of its actor is over and only its commands still write there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('storage_locks', static function (Blueprint $table): void {
            $table->boolean('is_turn_over')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('storage_locks', static function (Blueprint $table): void {
            $table->dropColumn('is_turn_over');
        });
    }
};
