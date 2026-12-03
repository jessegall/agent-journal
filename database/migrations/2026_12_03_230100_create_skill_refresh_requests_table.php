<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_refresh_requests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('skill_revision_id')->constrained('skill_revisions')->cascadeOnDelete();
            $table->boolean('is_retirement');
            $table->timestampTz('published_at')->nullable()->index();
            $table->timestampsTz();

            $table->unique(['skill_revision_id', 'is_retirement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_refresh_requests');
    }
};
