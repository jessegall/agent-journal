<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->foreignUlid('reply_inbox_id')->nullable()->constrained('inboxes')->nullOnDelete();
            $table->text('thinking_text')->default('');
            $table->unsignedInteger('thinking_sequence')->default(0);
            $table->unsignedInteger('thinking_revision')->default(0);
            $table->boolean('is_thinking_truncated')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reply_inbox_id');
            $table->dropColumn(['thinking_text', 'thinking_sequence', 'thinking_revision', 'is_thinking_truncated']);
        });
    }
};
