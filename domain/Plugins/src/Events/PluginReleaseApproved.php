<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * An owner approved a release of a plugin, which projects may use from now on.
 */
final readonly class PluginReleaseApproved implements PluginEvent
{
    public function __construct(public string $pluginId, public string $releaseId) {}
}
