<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps whether updates of the journal may use an account. Nobody chose yet, so an update uses no account that is there
 * until its user allows it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->string('update_use')->default('not_requested');
        });
    }

    public function down(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->dropColumn('update_use');
        });
    }
};
