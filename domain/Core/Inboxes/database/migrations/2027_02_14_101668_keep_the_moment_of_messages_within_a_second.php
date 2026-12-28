<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the order of messages that are written within one second, also of one that is saved later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->timestampTz('created_at', 6)->nullable()->change();
            $table->timestampTz('updated_at', 6)->nullable()->change();
        });
    }
};
