<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A plugin the journal knows: its stable key, where it comes from, who installed it and whether it is installed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugins', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->string('key', 120)->unique();
            $table->string('source', 400);
            $table->string('status', 16);
            $table->timestampsTz();
        });
    }
};
