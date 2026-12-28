<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps which chat a request with a key started, so the same request sent again gives that chat. It stays when the
     * chat is deleted, or the same request would start it anew.
     */
    public function up(): void
    {
        Schema::create('chat_start_receipts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('actor_id');
            $table->string('action', 16);
            $table->string('key_digest', 64);
            $table->string('input_digest', 64);
            $table->ulid('agent_actor_id');
            $table->ulid('inbox_id');
            $table->text('placement')->nullable();
            $table->timestampsTz();
            $table->unique(['actor_id', 'action', 'key_digest']);
        });
    }
};
