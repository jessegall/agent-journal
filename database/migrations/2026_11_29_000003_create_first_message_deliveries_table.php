<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('first_message_deliveries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // The first message of a new chat whose delivery failed, kept so it is sent again once, never twice.
            $table->foreignUlid('agent_id')->unique()->constrained('agents')->restrictOnDelete();
            $table->ulid('inbox_id');
            $table->text('body');
            $table->string('failure', 500);
            $table->timestampTz('failed_at');
            $table->timestampTz('retried_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('first_message_deliveries');
    }
};
