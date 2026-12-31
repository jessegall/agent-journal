<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Data\JournalDto;

/**
 * A plugin that is on, with the tools it gives.
 */
final class PluginTarget extends JournalDto
{
    /**
     * @param  string  $pluginId
     * @param  string  $name
     * @param  list<PluginToolDescription>  $tools
     */
    public function __construct(
        public readonly string $pluginId,
        public readonly string $name,
        public readonly array $tools,
    ) {}
}
