<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where the check of each import at GitHub stands. The branch is empty while a check has not read the default one.
 * Imports made before this had passed their check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->string('check_status', 20)->default('passed');
            $table->string('refusal', 40)->nullable();
            $table->unsignedSmallInteger('check_attempts')->default(0);
            $table->string('branch', 255)->nullable()->change();
        });

        DB::statement("create index repository_imports_checking on repository_imports (updated_at) where check_status = 'checking'");
    }
};
