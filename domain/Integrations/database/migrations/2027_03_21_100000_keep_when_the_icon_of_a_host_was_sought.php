<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('Only the new version writes a host without an icon; every row the installed one reads keeps its own.')]
class extends Migration
{
    /**
     * Lets a host be kept without an icon, with when its icon was sought.
     */
    public function up(): void
    {
        Schema::table('service_icons', static function (Blueprint $table): void {
            $table->string('type')->nullable()->change();
            $table->text('content')->nullable()->change();
            $table->timestampTz('sought_at')->nullable();
        });
    }

    /**
     * Drops the hosts without an icon and when an icon was sought.
     */
    public function down(): void
    {
        Schema::table('service_icons', static function (Blueprint $table): void {
            $table->dropColumn('sought_at');
        });
    }
};
