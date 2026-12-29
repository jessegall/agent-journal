<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notes whether a user has to act before a wait can end, such as approving a check.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('task_waits', static function (Blueprint $table): void {
            $table->boolean('needs_user')->default(false);
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('task_waits', static function (Blueprint $table): void {
            $table->dropColumn('needs_user');
        });
    }
};
