<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * A phase's recorded test run is a phase verification, and its table says so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('phase_checks', 'phase_verifications');
    }
};
