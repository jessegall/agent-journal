<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tunnel that is turned off stays the one the journal uses, so it is turned on again without choosing it anew.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_tunnels', function (Blueprint $table): void {
            $table->boolean('is_turned_on')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('journal_tunnels', function (Blueprint $table): void {
            $table->dropColumn('is_turned_on');
        });
    }
};
