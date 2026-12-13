<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps the folder its run worked in, so its command is shown with paths from there.
 */
return new class extends Migration
{
    /**
     * Adds the column.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->text('working_folder')->nullable();
        });
    }
};
