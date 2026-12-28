<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the toolkits a long text can name by the first word of each, without reading the others.
     */
    public function up(): void
    {
        Schema::table('toolkit_entries', static function (Blueprint $table): void {
            $table->rawIndex('first_word(name)', 'toolkit_entries_first_word_index');
        });
    }
};
