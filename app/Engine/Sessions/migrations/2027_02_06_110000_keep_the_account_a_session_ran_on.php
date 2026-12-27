<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The session of an agent keeps the account that has its conversation.
 */
return new class extends Migration
{
    /**
     * Adds the column. It stays empty for the sessions there are, whose next turn looks for the conversation.
     */
    public function up(): void
    {
        Schema::table('agent_sessions', static function (Blueprint $table): void {
            $table->ulid('account_id')->nullable();
        });
    }

    /**
     * Drops it.
     */
    public function down(): void
    {
        Schema::table('agent_sessions', static function (Blueprint $table): void {
            $table->dropColumn('account_id');
        });
    }
};
