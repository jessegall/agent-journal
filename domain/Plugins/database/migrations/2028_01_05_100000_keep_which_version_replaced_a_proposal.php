<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps which version replaced a proposal; one that was overtaken before closes with its next version.
     */
    public function up(): void
    {
        Schema::table('plugin_proposals', static function (Blueprint $table): void {
            $table->string('replaced_by_version', 120)->nullable();
        });
    }

    /**
     * Drops which version replaced a proposal.
     */
    public function down(): void
    {
        Schema::table('plugin_proposals', static function (Blueprint $table): void {
            $table->dropColumn('replaced_by_version');
        });
    }
};
