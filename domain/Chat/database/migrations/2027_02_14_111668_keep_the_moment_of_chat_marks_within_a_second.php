<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the order of the marks of a chat and its messages that are made within one second.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_marks', function (Blueprint $table): void {
            $table->timestampTz('created_at', 6)->nullable()->change();
            $table->timestampTz('updated_at', 6)->nullable()->change();
        });
    }
};
