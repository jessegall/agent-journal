<?php

declare(strict_types=1);

use App\Engine\Settings\InstallationId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Uid\Ulid;

return new class extends Migration
{
    /**
     * Gives the installation its id, once.
     */
    public function up(): void
    {
        $id = Str::lower((string) Str::ulid());
        $keyId = strtolower(Ulid::generate());

        DB::table('setting_values')->insertOrIgnore([
            'id' => $keyId,
            'key' => InstallationId::KEY,
            'value' => json_encode($id),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
