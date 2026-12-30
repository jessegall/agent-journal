<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Dto\MountSource;

/**
 * The volume a plugin keeps what it writes in, one for each project.
 */
final readonly class PluginDataVolume
{
    private const string PREFIX = 'journal-plugin-data-';

    /**
     * The volume of the plugin in the project.
     */
    public static function of(string $projectId, string $pluginKey): MountSource
    {
        return MountSource::of(self::PREFIX.strtolower($projectId)."-{$pluginKey}");
    }
}
