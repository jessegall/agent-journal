<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the name of the Git settings a checkout has together with others; none for one with settings of its own.
     */
    public function up(): void
    {
        Schema::table('project_checkouts', function (Blueprint $table): void {
            $table->string('settings_id', 26)->nullable();
        });
    }
};
