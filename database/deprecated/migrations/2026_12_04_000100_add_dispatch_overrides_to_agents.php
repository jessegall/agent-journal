<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An owner may set, per agent, whether it dispatches journal subagents and its driver's own; none set keeps its
 * profile's answer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->boolean('dispatch_override')->nullable();
            $table->boolean('native_dispatch_override')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->dropColumn(['dispatch_override', 'native_dispatch_override']);
        });
    }
};
