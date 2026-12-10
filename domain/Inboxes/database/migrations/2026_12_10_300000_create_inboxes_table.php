<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An inbox: a place its members write messages in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inboxes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('label', 120);
            $table->timestampsTz();
        });
    }
};
