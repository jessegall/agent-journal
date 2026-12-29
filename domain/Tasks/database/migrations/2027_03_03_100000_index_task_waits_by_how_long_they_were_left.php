<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lets the waits of one type that were looked at longest ago be read directly in order. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_waits', static function (Blueprint $table): void {
            $table->index(['type', 'updated_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('task_waits', static function (Blueprint $table): void {
            $table->dropIndex(['type', 'updated_at', 'id']);
        });
    }
};
