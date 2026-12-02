<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_folders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->unique()->constrained()->restrictOnDelete();
            $table->string('export_id', 64)->unique();
            $table->string('source_identity')->nullable();
            $table->unsignedBigInteger('generation')->default(1);
            $table->ulid('operation_id');
            $table->string('status', 16);
            $table->string('diagnostic')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_folders');
    }
};
