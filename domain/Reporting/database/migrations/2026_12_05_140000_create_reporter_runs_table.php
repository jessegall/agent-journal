<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reporter_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('actor_type', 16);
            $table->string('actor_id');
            $table->timestampTz('window_from');
            $table->timestampTz('window_until');
            $table->string('status', 16);
            $table->ulid('report_id')->nullable();
            $table->timestampsTz();

            $table->index(['actor_type', 'actor_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporter_runs');
    }
};
