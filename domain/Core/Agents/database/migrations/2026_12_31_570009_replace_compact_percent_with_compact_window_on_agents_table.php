<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every agent the auto-compact window in tokens in place of the percent, the nearest window of 400k to 1M.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->unsignedInteger('compact_window')->default(0);
        });

        DB::table('agents')->where('compact_percent', '>', 0)->update([
            'compact_window' => DB::raw('greatest(400000, least(1000000, compact_percent * 10000))'),
        ]);

        Schema::table('agents', static function (Blueprint $table): void {
            $table->dropColumn('compact_percent');
        });
    }

    /**
     * Gives every agent its percent back, from the window.
     */
    public function down(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->unsignedTinyInteger('compact_percent')->default(0);
        });

        DB::table('agents')->where('compact_window', '>', 0)->update([
            'compact_percent' => DB::raw('least(99, compact_window / 10000)'),
        ]);

        Schema::table('agents', static function (Blueprint $table): void {
            $table->dropColumn('compact_window');
        });
    }
};
