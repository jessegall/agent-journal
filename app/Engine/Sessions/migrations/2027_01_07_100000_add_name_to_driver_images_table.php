<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what each built image is a build of, so the builds of one image can be counted; none for one built before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_images', static function (Blueprint $table): void {
            $table->string('name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('driver_images', static function (Blueprint $table): void {
            $table->dropColumn('name');
        });
    }
};
