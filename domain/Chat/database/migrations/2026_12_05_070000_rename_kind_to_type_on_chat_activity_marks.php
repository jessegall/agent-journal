<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a chat activity mark records is its type, the word the project uses for a category of records.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_activity_marks', function (Blueprint $table): void {
            $table->renameColumn('kind', 'type');
        });
    }

    public function down(): void
    {
        Schema::table('chat_activity_marks', function (Blueprint $table): void {
            $table->renameColumn('type', 'kind');
        });
    }
};
