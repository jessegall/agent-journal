<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps which of its parent's messages a subagent received last, and in which version, as that is what its answer is
 * to.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->ulid('received_message_id')->nullable();
            $table->unsignedInteger('received_message_number')->nullable();
            $table->unsignedInteger('received_message_version')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->dropColumn(['received_message_id', 'received_message_number', 'received_message_version']);
        });
    }
};
