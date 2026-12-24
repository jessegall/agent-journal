<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives each automation the integrations it uses, by their reference, with whether their changes ask first.
     */
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->jsonb('integrations')->default('{}');
        });
    }

    public function down(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->dropColumn('integrations');
        });
    }
};
