<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why and when a chat was shared with the other journal no longer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_links', function (Blueprint $table): void {
            $table->string('ending', 8)->nullable();
            $table->timestampTz('ended_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('journal_links', function (Blueprint $table): void {
            $table->dropColumn(['ending', 'ended_at']);
        });
    }
};
