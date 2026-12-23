<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps with a message what led to it when the journal wrote it by itself, and finds what an agent read since its turn
 * began.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', static function (Blueprint $table): void {
            $table->jsonb('cause')->nullable();
        });

        Schema::table('message_readers', static function (Blueprint $table): void {
            $table->index(['actor_id', 'created_at']);
            $table->dropIndex(['actor_id']);
        });
    }
};
