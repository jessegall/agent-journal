<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A sequence's runs are found by an index that leads with the sequence.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sequence_runs', function (Blueprint $table): void {
            $table->index('sequence_id');
        });
    }
};
