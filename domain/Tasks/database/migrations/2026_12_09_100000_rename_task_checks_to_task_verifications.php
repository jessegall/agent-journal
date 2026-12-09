<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * A task's bound test run is a task verification, and its table says so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('task_checks', 'task_verifications');
    }
};
