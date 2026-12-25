<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An import an agent starts keeps every subject its turn counted for, whose chats allow the account at each request. One
 * a user started keeps none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->json('work_subjects')->default('[]');
        });
    }

    public function down(): void
    {
        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->dropColumn('work_subjects');
        });
    }
};
