<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what a question shows, in which version, and whether that was accepted or refused, with the earlier versions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table): void {
            $table->jsonb('shows')->default('[]');
            $table->jsonb('earlier_versions')->default('[]');
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('verdict', 16)->nullable();
            $table->text('reason')->nullable();
        });
    }
};
