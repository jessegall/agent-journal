<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives a link the machine its folder is on, and whether its files stay there.
     */
    public function up(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->text('machine')->nullable();

            $table->boolean('keeps_files')->default(false);
        });
    }
};
