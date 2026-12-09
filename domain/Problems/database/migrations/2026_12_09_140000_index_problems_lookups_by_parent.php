<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A problem's ignores are found by an index that leads with the problem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('problem_ignores', function (Blueprint $table): void {
            $table->index('problem_id');
        });
    }
};
