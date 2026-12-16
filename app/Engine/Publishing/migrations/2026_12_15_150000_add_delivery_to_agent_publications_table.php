<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The digest of the version of its files an agent uses, which delivery was requested last, and why the last one failed.
 */
return new class extends Migration
{
    /**
     * Adds the version in use, the number of the newest delivery requested and the reason of a failed delivery.
     */
    public function up(): void
    {
        Schema::table('agent_publications', function (Blueprint $table): void {
            $table->text('selected_digest')->nullable();
            $table->integer('requested_number')->default(0);
            $table->text('delivery_failure')->nullable();
        });
    }

    /**
     * Takes them away again.
     */
    public function down(): void
    {
        Schema::table('agent_publications', function (Blueprint $table): void {
            $table->dropColumn(['selected_digest', 'requested_number', 'delivery_failure']);
        });
    }
};
