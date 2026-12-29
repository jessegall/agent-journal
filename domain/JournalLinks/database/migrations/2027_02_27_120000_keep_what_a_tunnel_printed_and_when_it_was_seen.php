<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tunnel keeps the address its program printed in the run that goes on now, and when that program was last seen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->string('printed_address')->nullable();
            $table->timestampTz('seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->dropColumn(['printed_address', 'seen_at']);
        });
    }
};
