<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An inbox an agent makes keeps every subject the turn of that agent counted for, such as the chat it was made in. One a
 * user made, and one from before, keeps none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inboxes', static function (Blueprint $table): void {
            $table->json('work_subjects')->default('[]');
        });
    }

    public function down(): void
    {
        Schema::table('inboxes', static function (Blueprint $table): void {
            $table->dropColumn('work_subjects');
        });
    }
};
