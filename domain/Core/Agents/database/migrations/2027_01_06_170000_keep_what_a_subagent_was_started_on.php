<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what a subagent was started on with the receipt of its work, so asking again gives the same receipt after its
 * settings changed. Earlier receipts stay as they are.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->string('provider')->nullable();
            $table->string('model')->nullable();
            $table->string('effort')->nullable();
            $table->string('workspace_mode')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->dropColumn(['provider', 'model', 'effort', 'workspace_mode']);
        });
    }
};
