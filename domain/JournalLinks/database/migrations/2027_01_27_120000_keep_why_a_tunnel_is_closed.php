<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tunnel keeps why it is not open, since when, whether it got a new name for that, and that its owners were told.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_tunnels', function (Blueprint $table): void {
            $table->string('fault', 32)->nullable();
            $table->boolean('is_renamed')->default(false);
            $table->timestampTz('closed_at')->nullable();
            $table->timestampTz('owners_told_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('journal_tunnels', function (Blueprint $table): void {
            $table->dropColumn(['fault', 'is_renamed', 'closed_at', 'owners_told_at']);
        });
    }
};
