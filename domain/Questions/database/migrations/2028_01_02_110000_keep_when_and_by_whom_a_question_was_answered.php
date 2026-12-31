<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps when a question was answered, and whether a user or an agent did.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table): void {
            $table->timestamp('answered_at')->nullable();
            $table->string('answered_by_type', 16)->nullable();
        });
    }
};
