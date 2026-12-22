<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the chats in which the agents may do everything with an account without asking its owner each time.
 */
return new class extends Migration
{
    /**
     * Adds the list of those chats, empty for every account.
     */
    public function up(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->jsonb('allowed_chats')->default('[]');
        });
    }
};
