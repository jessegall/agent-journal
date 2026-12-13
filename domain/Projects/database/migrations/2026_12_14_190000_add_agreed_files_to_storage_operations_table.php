<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives the work that deletes a storage the list of what its owner agreed to lose.
     */
    public function up(): void
    {
        Schema::table('storage_operations', function (Blueprint $table): void {
            $table->jsonb('agreed_files')->nullable();
        });
    }
};
