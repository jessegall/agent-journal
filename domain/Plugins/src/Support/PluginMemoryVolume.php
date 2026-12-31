<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Dto\MountSource;

/**
 * The volume with what the scans of a project remember, so a next scan is quick.
 */
final readonly class PluginMemoryVolume
{
    private const string PREFIX = 'journal-plugin-memory-';

    /**
     * The volume of the project.
     */
    public static function of(string $projectId): MountSource
    {
        return MountSource::of(self::PREFIX.strtolower($projectId));
    }
}
