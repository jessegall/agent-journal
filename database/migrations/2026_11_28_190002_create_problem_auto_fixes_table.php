<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_auto_fixes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('actor_type', 16);
            $table->ulid('actor_id');
            $table->string('type', 32);
            $table->timestampsTz();

            $table->unique(['actor_type', 'actor_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_auto_fixes');
    }
};
