<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the protocol a machine named when it asked over its line.
 */
return new #[RunsBesideOldVersion('Adds a column with a default.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('machine_offers', static function (Blueprint $table): void {
            $table->unsignedInteger('protocol')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('machine_offers', static function (Blueprint $table): void {
            $table->dropColumn('protocol');
        });
    }
};
