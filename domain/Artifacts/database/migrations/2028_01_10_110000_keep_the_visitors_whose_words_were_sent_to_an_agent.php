<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the visitors whose words were sent to an agent, each as an actor of its own. The rows stay when the artifact
 * goes, so their words stay words from outside.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artifact_visitors', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('artifact_id')->index();
            $table->ulid('inbox_id');
            $table->foreignUlid('actor_id')->unique()->constrained('actors');
            $table->string('name', 40);
            $table->timestampsTz();

            $table->unique(['inbox_id', 'name']);
        });
    }
};
