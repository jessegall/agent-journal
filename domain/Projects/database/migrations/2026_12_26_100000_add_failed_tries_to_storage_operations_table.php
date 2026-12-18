<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Counts the tries of a storage operation that broke off on an error nobody foresaw.
     */
    public function up(): void
    {
        Schema::table('storage_operations', function (Blueprint $table): void {
            $table->unsignedInteger('failed_tries')->default(0);
        });
    }
};
