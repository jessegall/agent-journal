<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds after how many tokens the driver of an agent compacts, as it last reported it; 0 when it chooses that itself.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->unsignedInteger('used_compact_window')->nullable();
        });
    }
};
