<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links each run on a machine to the bundle it gets and the branch it returns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machine_agents', static function (Blueprint $table): void {
            $table->ulid('outbound_bundle_id')->nullable();
            $table->ulid('return_bundle_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('machine_agents', static function (Blueprint $table): void {
            $table->dropColumn(['outbound_bundle_id', 'return_bundle_id']);
        });
    }
};
