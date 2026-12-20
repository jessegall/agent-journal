<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An account can be of a service its owner described with a spec or an MCP address: its name, its reviewed actions, and
 * a version that goes up with each change of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1);
            $table->string('name', 80)->nullable();
            $table->jsonb('definition')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->dropColumn(['version', 'name', 'definition']);
        });
    }
};
