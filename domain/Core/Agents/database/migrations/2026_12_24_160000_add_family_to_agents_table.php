<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds an agent's immediate parent, how it was started as a subagent, the subject it was started in and the key of a native child.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->ulid('parent_id')->nullable();

            $table->string('subagent_type', 20)->nullable();
            $table->string('origin_subject', 191)->nullable();
            $table->string('native_key', 64)->nullable();

            $table->foreign('parent_id')->references('id')->on('agents')->nullOnDelete();
            $table->unique(['parent_id', 'native_key']);
            $table->index(['origin_subject', 'number']);
        });
    }
};
