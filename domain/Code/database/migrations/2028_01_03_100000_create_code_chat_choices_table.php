<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The chat each person chose for the editor of each project.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_chat_choices', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('project_id');
            $table->string('actor_id', 64);
            $table->ulid('inbox_id');
            $table->timestampsTz();

            $table->unique(['project_id', 'actor_id']);
        });
    }
};
