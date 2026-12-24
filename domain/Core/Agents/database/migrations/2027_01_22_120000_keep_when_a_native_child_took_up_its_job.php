<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps when a native child took up the job it is on, apart from its first start.
     */
    public function up(): void
    {
        Schema::table('native_occurrences', static function (Blueprint $table): void {
            $table->timestamp('started_at')->nullable();
        });

        DB::statement('update native_occurrences set started_at = coalesce(created_at, now())');

        Schema::table('native_occurrences', static function (Blueprint $table): void {
            $table->timestamp('started_at')->nullable(false)->change();
        });
    }
};
