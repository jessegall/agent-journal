<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds whether a checkout has Git settings of its own, and in which version of its repository the journal looked.
     */
    public function up(): void
    {
        Schema::table('project_checkouts', function (Blueprint $table): void {
            $table->boolean('has_git_settings')->default(false);
            $table->string('settings_generation')->nullable();
        });
    }
};
