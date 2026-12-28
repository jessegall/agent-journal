<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the instructions a long text can name by the first word of each, without reading the others.
     */
    public function up(): void
    {
        Schema::table('user_instructions', static function (Blueprint $table): void {
            $table->rawIndex('first_word(name)', 'user_instructions_first_word_index');
        });
    }
};
