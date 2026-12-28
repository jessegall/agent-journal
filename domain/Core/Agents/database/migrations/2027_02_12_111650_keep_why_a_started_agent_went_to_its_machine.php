<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps with the receipt of the work of a started agent why it went to its machine, so asking again gives the same
 * answer. Earlier receipts stay without it.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->text('placement')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->dropColumn('placement');
        });
    }
};
