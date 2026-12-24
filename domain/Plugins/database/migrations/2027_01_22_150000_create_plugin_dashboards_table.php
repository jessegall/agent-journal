<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_dashboards', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plugin_id')->constrained('plugins')->cascadeOnDelete();
            $table->foreignUlid('project_plugin_id')->unique()->constrained('project_plugins')->cascadeOnDelete();
            $table->string('start')->nullable();
            $table->jsonb('pages')->nullable();
            $table->timestamp('made_at')->nullable();
            $table->timestamp('requested_at', 6)->nullable()->index();
            $table->timestamp('started_at', 6)->nullable();
            $table->text('failure')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['plugin_id', 'id']);
        });
    }
};
