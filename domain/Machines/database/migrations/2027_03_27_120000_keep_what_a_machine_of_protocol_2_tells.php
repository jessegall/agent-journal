<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what a machine of protocol 2 measured as free, and whether its clock is off.
 */
return new #[RunsBesideOldVersion('It adds columns with a default that the old version leaves alone.')]
class extends Migration
{
    public function up(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->unsignedBigInteger('free_memory_bytes')->default(0);
            $table->unsignedBigInteger('free_disk_bytes')->default(0);
            $table->boolean('is_clock_off')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('machines', static function (Blueprint $table): void {
            $table->dropColumn(['free_memory_bytes', 'free_disk_bytes', 'is_clock_off']);
        });
    }
};
