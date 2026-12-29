<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finds the questions of one status by their number, for the count and the list of the open ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', static function (Blueprint $table): void {
            $table->index(['status', 'number']);
        });
    }
};
