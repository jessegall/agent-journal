<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An actor: someone who acts, named by its key. Users and agents are linked to it when they are rebuilt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actors', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->timestampsTz();
        });
    }
};
