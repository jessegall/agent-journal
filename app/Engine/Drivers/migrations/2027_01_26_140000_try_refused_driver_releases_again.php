<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gives each refused release of a driver one more try: its lock did not say that the driver has an install script,
     * so npm never put the program in place and no release could pass.
     */
    public function up(): void
    {
        $refused = DB::table('driver_releases')->where('status', 'refused')->get(['id', 'package_lock']);

        foreach ($refused as $release) {
            $lock = json_decode($release->package_lock, true, flags: JSON_THROW_ON_ERROR);

            foreach (array_keys($lock['packages']['']['dependencies'] ?? []) as $package) {
                $lock['packages']["node_modules/{$package}"]['hasInstallScript'] = true;
            }

            DB::table('driver_releases')->where('id', $release->id)->update([
                'package_lock' => json_encode(
                    $lock,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                )."\n",
                'status' => 'found',
                'refusal' => null,
            ]);
        }
    }
};
