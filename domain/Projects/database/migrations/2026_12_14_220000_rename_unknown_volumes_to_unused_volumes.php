<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps every unused volume the inspection finds, recognised or not, with its project and what Docker reported about it.
     */
    public function up(): void
    {
        Schema::rename('unknown_volumes', 'unused_volumes');

        Schema::table('unused_volumes', function (Blueprint $table): void {
            $table->ulid('project_id')->nullable();

            $table->jsonb('inspection')->nullable();
        });
    }
};
