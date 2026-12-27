<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the owner's choice of how many agents fit on a connected machine.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->unsignedSmallInteger('agents_at_once')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->dropColumn('agents_at_once');
        });
    }
};
