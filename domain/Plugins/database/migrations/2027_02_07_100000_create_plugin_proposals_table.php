<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_proposals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->index();
            $table->ulid('project_id')->nullable()->index();
            $table->foreignUlid('release_id')->nullable()->constrained('plugin_releases')->nullOnDelete();

            $table->string('source_type', 16);
            $table->string('source_location', 380);
            $table->string('source_revision', 120)->nullable();
            $table->string('commit', 40)->nullable();
            $table->text('reason');
            $table->boolean('is_release_new')->default(false);
            $table->string('status', 16)->index();
            $table->text('failure')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_proposals');
    }
};
