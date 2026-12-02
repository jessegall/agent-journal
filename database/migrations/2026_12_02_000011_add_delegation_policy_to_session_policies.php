<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a frozen start may delegate: empty on every policy frozen before delegation existed, which keeps its older
 * fingerprint and delegates nothing, and written on every newer one, even when it delegates nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_policies', function (Blueprint $table) {
            $table->json('delegation_policy')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('session_policies', function (Blueprint $table) {
            $table->dropColumn('delegation_policy');
        });
    }
};
