<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps how far the agent's own copy of a project lies behind the branch it was made from.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->jsonb('copy_lag')->nullable();
        });
    }
};
