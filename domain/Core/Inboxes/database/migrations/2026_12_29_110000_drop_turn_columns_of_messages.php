<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A message no longer keeps the turn it ended, nor a receipt the turn it was shown in: nothing read them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->dropUnique(['actor_id', 'turn_id']);
            $table->dropUnique(['actor_id', 'closing_hook_id']);
            $table->dropColumn(['turn_id', 'closing_hook_id']);
        });

        Schema::table('message_receipts', function (Blueprint $table): void {
            $table->dropIndex(['actor_id', 'last_turn_id']);
            $table->dropColumn(['last_run_id', 'last_turn_id']);
        });
    }
};
