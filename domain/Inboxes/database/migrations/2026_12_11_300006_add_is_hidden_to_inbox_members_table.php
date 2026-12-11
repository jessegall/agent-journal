<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a member hid the inbox from its open chats, until it opens the inbox again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false);
        });
    }
};
