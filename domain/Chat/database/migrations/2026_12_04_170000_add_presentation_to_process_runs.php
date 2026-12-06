<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The conversation a run started from, captured at its admission, and how the run is shown there: its presentation
 * and the revision each change of it counts up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_runs', function (Blueprint $table): void {
            $table->ulid('conversation_inbox_id')->nullable();
            $table->string('presentation')->nullable();
            $table->unsignedInteger('presentation_revision')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('process_runs', function (Blueprint $table): void {
            $table->dropColumn(['conversation_inbox_id', 'presentation', 'presentation_revision']);
        });
    }
};
