<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps which saved key an integration signs in with; none for one with a sign-in of its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->string('key_token', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->dropColumn('key_token');
        });
    }
};
