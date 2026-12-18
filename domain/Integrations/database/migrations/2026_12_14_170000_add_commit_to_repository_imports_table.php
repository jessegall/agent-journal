<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives an import the branch and commit it was confirmed with; one preview confirmed twice gives one import.
     */
    public function up(): void
    {
        Schema::table('repository_imports', function (Blueprint $table): void {
            $table->string('branch');
            $table->string('commit', 64);

            $table->unique(['account_id', 'repository', 'commit']);
        });
    }
};
