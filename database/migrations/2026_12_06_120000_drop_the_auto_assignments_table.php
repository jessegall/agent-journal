<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Auto assignment is removed: an installation that made its table loses it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('auto_assignments');
    }
};
