<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where each comment on lines of a file stands, and the message it went out with.
 */
return new #[RunsBesideOldVersion('Makes a new table the old version never reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('code_comments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('project_id');
            $table->string('path', 1024);
            $table->unsignedInteger('first_line');
            $table->text('code');
            $table->string('quote', 1000)->nullable();
            $table->string('quote_before', 32)->nullable();
            $table->string('quote_after', 32)->nullable();
            $table->unsignedInteger('quote_start')->nullable();
            $table->ulid('inbox_id');
            $table->ulid('message_id');
            $table->string('actor_id', 64);
            $table->boolean('is_question')->default(false);
            $table->boolean('is_resolved')->default(false);
            $table->timestampsTz();

            $table->index(['project_id', 'path']);
        });
    }
};
