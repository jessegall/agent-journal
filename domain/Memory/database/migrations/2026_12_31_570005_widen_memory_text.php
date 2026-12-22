<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gives a memory room for a fact with its reason and where it came from: 1,000 characters instead of 400.
 */
return new class extends Migration
{
    /**
     * Widens the text of every memory.
     */
    public function up(): void
    {
        Schema::table('memories', function (Blueprint $table): void {
            $table->string('text', 1000)->change();
        });
    }
};
