<?php

declare(strict_types=1);

namespace App\Engine\Updates\Listeners;

use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Updates\UpdateFolder;

/**
 * Writes for the host updater whether the journal updates by itself, each time that setting changes.
 */
final readonly class WriteUpdateSwitch
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * Writes the switch when the setting that changed is the one for automatic updates.
     */
    public function handle(SettingUpdated $updated): void
    {
        if ($updated->key !== UpdateFolder::AUTOMATIC) {
            return;
        }

        $this->folder->writeAutomatic();
    }
}
