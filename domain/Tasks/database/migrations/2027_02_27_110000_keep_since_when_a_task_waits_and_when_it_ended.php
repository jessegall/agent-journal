<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps when a task ended and since when a blocked one waits; those that did before get the moment of their last change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->timestampTz('ended_at')->nullable();
            $table->timestampTz('waiting_since')->nullable();
        });

        DB::table('tasks')->whereIn('status', ['completed', 'cancelled'])->update(['ended_at' => DB::raw('updated_at')]);
        DB::table('tasks')->where('status', 'blocked')->update(['waiting_since' => DB::raw('updated_at')]);
    }
};
