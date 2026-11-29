<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_handoffs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // Only a ticket's digest is kept; the ticket itself travels once, in one link.
            $table->char('ticket_digest', 64)->unique();
            $table->foreignUlid('attempt_id')->constrained('integration_attempts')->restrictOnDelete();
            $table->string('step', 16);
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_handoffs');
    }
};
