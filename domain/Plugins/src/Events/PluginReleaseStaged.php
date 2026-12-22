<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A release of a plugin was staged, for an owner to review.
 */
final readonly class PluginReleaseStaged implements PluginEvent
{
    public function __construct(public string $pluginId, public string $releaseId) {}
}
