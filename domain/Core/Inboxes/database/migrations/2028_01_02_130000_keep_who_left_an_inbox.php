<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the users who left an inbox.
     */
    public function up(): void
    {
        Schema::table('inboxes', function (Blueprint $table): void {
            $table->json('left_user_ids')->default('[]');
        });
    }

    public function down(): void
    {
        Schema::table('inboxes', function (Blueprint $table): void {
            $table->dropColumn('left_user_ids');
        });
    }
};
