<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the receipts of the work a parent gave a journal subagent: the original pair, the subject, the digests of
     * the request and the inbox and first message of the brief, kept after either agent goes.
     */
    public function up(): void
    {
        Schema::create('agent_assignments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('parent_id');
            $table->ulid('parent_actor_id');
            $table->ulid('child_id');
            $table->ulid('child_actor_id');

            $table->string('subject', 191);
            $table->string('request_digest', 64);
            $table->string('input_digest', 64);

            $table->ulid('inbox_id');
            $table->ulid('message_id');

            $table->timestamps();

            $table->unique(['parent_id', 'request_digest']);
            $table->unique('inbox_id');
            $table->unique('child_actor_id');

            $table->index(['parent_actor_id', 'subject']);
        });
    }
};
