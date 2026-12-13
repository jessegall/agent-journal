<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An agent's draft of a creation dialog: the sentence it drafts from, the dialog's fields, and the values it gave.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drafts', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('dialog', 120);

            $table->json('fields');
            $table->text('sentence');
            $table->string('status', 16);
            $table->json('values');
            $table->text('refusal')->nullable();
            $table->string('inbox_id', 64)->nullable();
            $table->timestampsTz();
            $table->index(['actor_id', 'created_at']);
        });
    }
};
