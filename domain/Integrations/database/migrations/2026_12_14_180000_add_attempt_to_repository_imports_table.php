<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives an import the number of its clone attempt, the digest of that attempt's one-time token and why it failed.
     */
    public function up(): void
    {
        Schema::table('repository_imports', function (Blueprint $table): void {
            $table->unsignedInteger('attempt')->default(0);
            $table->string('token_digest', 64)->nullable()->unique();
            $table->text('note')->default('');
        });
    }
};
