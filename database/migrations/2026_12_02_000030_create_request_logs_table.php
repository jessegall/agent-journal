<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The rolling log of the requests the journal served: what came in and went out with its secrets masked, how long it
 * took, how many queries and models it read and who asked, the newest kept up to the configured limit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('method', 10);
            $table->string('path', 2048);
            $table->string('route_name', 255)->nullable();
            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('duration_ms');
            $table->unsignedInteger('queries_run')->default(0);
            $table->unsignedInteger('models_loaded')->default(0);
            $table->string('actor_type', 64)->nullable();
            $table->char('actor_id', 36)->nullable();
            $table->json('request_headers');
            $table->text('request_body')->nullable();
            $table->boolean('is_request_body_cut')->default(false);
            $table->string('response_content_type', 255)->nullable();
            $table->text('response_body')->nullable();
            $table->boolean('is_response_body_cut')->default(false);
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_logs');
    }
};
