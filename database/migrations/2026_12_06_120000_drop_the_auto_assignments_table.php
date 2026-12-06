<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Auto assignment is removed (task 4925): an installation that made its table loses it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('auto_assignments');
    }
};
