<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Data\StagePluginReleaseData;

/**
 * The release a plugin's update check selected from its original source.
 */
final readonly class PluginUpdate
{
    public function __construct(
        public string $pluginId,
        public string $checkId,
        public string $version,
        public StagePluginReleaseData $source,
    ) {}
}
