<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps what stands around the words a comment is about, which tells them from the same words elsewhere in the text.
     */
    public function up(): void
    {
        Schema::table('comments', static function (Blueprint $table): void {
            $table->string('quote_before', 32)->nullable();
            $table->string('quote_after', 32)->nullable();
            $table->unsignedInteger('quote_start')->nullable();
        });
    }
};
