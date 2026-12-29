<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A hook that was set aside keeps when it is tried again; those of the last day are tried ten minutes from now. An older
 * one stays aside: what it brings is about work that is long over.
 */
return new class extends Migration
{
    /**
     * Adds the column and plans the next try of the hooks that are aside.
     */
    public function up(): void
    {
        Schema::table('hook_events', static function (Blueprint $table): void {
            $table->timestampTz('next_try_at')->nullable()->index();

            $table->unsignedSmallInteger('retries')->default(0);
        });

        DB::table('hook_events')
            ->where('attempts', '>=', 3)
            ->where('created_at', '>=', now()->subDay())
            ->update(['next_try_at' => now()->addMinutes(10)]);
    }

    /**
     * Drops the column.
     */
    public function down(): void
    {
        Schema::table('hook_events', static function (Blueprint $table): void {
            $table->dropColumn(['next_try_at', 'retries']);
        });
    }
};
