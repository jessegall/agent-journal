<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A plugin and its choices in every project were deleted.
 */
final readonly class PluginDeleted implements PluginEvent
{
    public function __construct(public string $pluginId) {}
}
