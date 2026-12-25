<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds who started work on a storage, for work that reads a repository as that actor; none for work from before, which
     * reads what anybody may read.
     */
    public function up(): void
    {
        Schema::table('storage_operations', function (Blueprint $table): void {
            $table->string('starter_actor_id', 64)->nullable();
        });
    }
};
