<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds a native agent by the key its driver gave it, as each start and stop of one names no more.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->index('native_key');
        });
    }
};
