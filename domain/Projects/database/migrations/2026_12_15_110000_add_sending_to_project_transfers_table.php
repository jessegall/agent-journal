<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds to project_transfers the paths the owner chose to send and the storage work that sends them.
     */
    public function up(): void
    {
        Schema::table('project_transfers', function (Blueprint $table): void {
            $table->jsonb('chosen_paths')->default('[]');

            $table->ulid('operation_id')->nullable();
        });
    }
};
