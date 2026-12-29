<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How often a screen was given back by a worker that was lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_screens', function (Blueprint $table): void {
            $table->unsignedSmallInteger('times_given_back')->default(0);
        });
    }
};
