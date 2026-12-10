<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_handlings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->constrained('messages')->restrictOnDelete();
            $table->string('reader_type', 16);
            $table->string('reader_id', 64);
            $table->boolean('exclusive');
            $table->timestampTz('granted_at');
            $table->timestampTz('delivered_at')->nullable();

            $table->unique(['message_id', 'reader_type', 'reader_id']);
        });

        DB::statement('CREATE UNIQUE INDEX message_handlings_one_claim ON message_handlings (message_id) WHERE exclusive');
    }

    public function down(): void
    {
        Schema::dropIfExists('message_handlings');
    }
};
