<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives the work that copies a project's files the storage it copies them from.
     */
    public function up(): void
    {
        Schema::table('storage_operations', function (Blueprint $table): void {
            $table->ulid('source_id')->nullable();
        });
    }
};
