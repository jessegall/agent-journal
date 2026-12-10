<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Saved command aliases are gone: an agent runs its commands in its own shell, so no line runs under a saved name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('command_aliases');
    }

    public function down(): void {}
};
