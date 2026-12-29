<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    /**
     * Moves the releases of plugins from the storage folder, which not every service shares, to the releases folder.
     */
    public function up(): void
    {
        $old = storage_path('app/plugins/releases');
        // The settings of the plugins are not loaded while that domain is switched off, those of the uploads always are.
        $new = config('filesystems.disks.uploads.root').'/plugin-releases';

        if (! File::isDirectory($old)) {
            return;
        }

        foreach (File::directories($old) as $folder) {
            $name = basename($folder);

            if ($name === 'staging' || File::isDirectory("{$new}/{$name}")) {
                continue;
            }

            // The two folders can lie on different disks, where a folder cannot be renamed into place.
            File::ensureDirectoryExists($new);
            File::deleteDirectory("{$new}/.{$name}");
            File::copyDirectory($folder, "{$new}/.{$name}");
            File::moveDirectory("{$new}/.{$name}", "{$new}/{$name}");
            File::deleteDirectory($folder);
        }
    }
};
