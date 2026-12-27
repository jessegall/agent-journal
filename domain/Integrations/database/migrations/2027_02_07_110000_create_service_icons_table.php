<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of the icons of services, one for each host, and lets an account name the one of its service.
     */
    public function up(): void
    {
        Schema::create('service_icons', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('host')->unique();
            $table->string('type');
            $table->text('content');
            $table->timestampsTz();
        });

        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->foreignUlid('service_icon_id')->nullable()->constrained('service_icons')->nullOnDelete();
            $table->timestampTz('icon_sought_at')->nullable();
        });
    }

    /**
     * Drops the table and what an account knows of its icon.
     */
    public function down(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('service_icon_id');
            $table->dropColumn('icon_sought_at');
        });

        Schema::dropIfExists('service_icons');
    }
};
