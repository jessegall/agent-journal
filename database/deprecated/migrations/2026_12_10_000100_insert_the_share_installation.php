<?php

declare(strict_types=1);

use App\Deprecated\Sharing\Models\ShareInstallation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The one share installation row every sharing command locks exists from the install on, so no command makes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = CarbonImmutable::now();

        // An install made before the row had its fixed id holds it under another id; the fixed one replaces it.
        DB::table('share_installations')->where('id', '!=', ShareInstallation::INSTALLATION_ID)->delete();

        DB::table('share_installations')->insertOrIgnore([
            'id' => ShareInstallation::INSTALLATION_ID,
            'name' => ShareInstallation::NAME,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('share_installations')->where('id', ShareInstallation::INSTALLATION_ID)->delete();
    }
};
