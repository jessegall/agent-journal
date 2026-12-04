<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A mark projected from a committed fact: the chat it was placed in, the source it stands for, its version and the safe
 * snapshot it shows; a mark from before keeps its kind and subject.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_activity_marks', function (Blueprint $table): void {
            $table->foreignUlid('chat_id')->nullable()->constrained('inboxes')->cascadeOnDelete();
            $table->string('source_type')->nullable();
            $table->string('source_id')->nullable();
            $table->unsignedInteger('version')->nullable();
            $table->timestampTz('occurred_at')->nullable();
            $table->timestampTz('first_visible_at')->nullable();
            $table->jsonb('snapshot')->nullable();
            $table->string('kind')->nullable()->change();
            $table->string('subject')->nullable()->change();

            $table->unique(['chat_id', 'source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::table('chat_activity_marks', function (Blueprint $table): void {
            $table->dropUnique(['chat_id', 'source_type', 'source_id']);
            $table->dropConstrainedForeignId('chat_id');
            $table->dropColumn(['source_type', 'source_id', 'version', 'occurred_at', 'first_visible_at', 'snapshot']);
        });
    }
};
