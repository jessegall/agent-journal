<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process an agent started in the background has a name, and the code it ended with once it ended.
 */
return new class extends Migration
{
    /**
     * Adds the two columns.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->string('name', 120)->nullable();

            $table->integer('exit_code')->nullable();
        });
    }
};
