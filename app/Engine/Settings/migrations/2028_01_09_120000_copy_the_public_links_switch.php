<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new #[RunsBesideOldVersion('Copies a choice to a new key the old version never reads.')] class extends Migration
{
    /**
     * The switch as artifacts kept it, and as the journal keeps it for everything it shares.
     */
    private const string BEFORE = 'artifacts.public_links';

    private const string AFTER = 'sharing.public_links';

    /**
     * Copies the choice somebody made. The old one stays for the version that still runs beside this one.
     */
    public function up(): void
    {
        foreach (DB::table('setting_values')->where('key', self::BEFORE)->get() as $setting) {
            DB::table('setting_values')->insertOrIgnore([
                'id' => strtolower((string) Str::ulid()),
                'key' => self::AFTER,
                'value' => $setting->value,
                'created_at' => $setting->created_at,
                'updated_at' => $setting->updated_at,
            ]);
        }
    }

    /**
     * Forgets the copy.
     */
    public function down(): void
    {
        DB::table('setting_values')->where('key', self::AFTER)->delete();
    }
};
