<?php

declare(strict_types=1);

namespace App\Engine\Updates\Listeners;

use App\Engine\Machine\MachineShares;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Updates\UpdateFolder;

/**
 * Writes for the host updater whether the journal updates by itself and whether it clears the build cache after an
 * update, and for the development stack whether it reloads on each change, each time one of those settings changes.
 */
final readonly class WriteUpdateSwitch
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * Writes the switch of the updater's setting that changed; other settings leave the updater alone.
     */
    public function handle(SettingUpdated $updated): void
    {
        match ($updated->key) {
            UpdateFolder::AUTOMATIC => $this->folder->writeAutomatic(),
            UpdateFolder::CLEAR_BUILD_CACHE => $this->folder->writeBuildCache(),
            UpdateFolder::HOT_RELOAD => $this->folder->writeHotReload(),
            MachineShares::TOTAL, MachineShares::AGENT_MEMORY => $this->folder->writeAgentMemory(),
            default => null,
        };
    }
}
