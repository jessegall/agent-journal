<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the words of the text a comment is about.
     */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table): void {
            $table->string('quote', 1000)->nullable();
        });
    }
};
