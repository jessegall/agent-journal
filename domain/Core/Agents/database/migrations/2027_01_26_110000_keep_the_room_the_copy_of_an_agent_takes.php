<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps how many bytes the agent's own copy of a project takes, for those that have one.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->unsignedBigInteger('copy_bytes')->nullable()->index();
        });
    }
};
