<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A message keeps every subject the turn of its writer counted for, such as the chats that reached it. One from before
 * has none kept, which is not the same as a writer that worked for nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', static function (Blueprint $table): void {
            $table->json('work_subjects')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('messages', static function (Blueprint $table): void {
            $table->dropColumn('work_subjects');
        });
    }
};
