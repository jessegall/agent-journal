<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives an import the work of its project that its clone fills, which the import's end ends.
     */
    public function up(): void
    {
        Schema::table('repository_imports', function (Blueprint $table): void {
            $table->ulid('fill_operation_id')->nullable();
        });
    }
};
