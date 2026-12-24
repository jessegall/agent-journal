<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the one chat an integration is used in; none for one that is used in every chat of its owner.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->string('inbox_id', 26)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->dropColumn('inbox_id');
        });
    }
};
