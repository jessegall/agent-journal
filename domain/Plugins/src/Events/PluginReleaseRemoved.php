<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A release nobody approved was removed.
 */
final readonly class PluginReleaseRemoved implements PluginEvent
{
    public function __construct(public string $pluginId, public string $releaseId) {}
}
