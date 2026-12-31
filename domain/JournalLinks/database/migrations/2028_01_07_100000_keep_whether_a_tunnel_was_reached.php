<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tunnel keeps what the journal got at its public address, and when it looked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->string('reach')->nullable();
            $table->timestampTz('checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->dropColumn(['reach', 'checked_at']);
        });
    }
};
