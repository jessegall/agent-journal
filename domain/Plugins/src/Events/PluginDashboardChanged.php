<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A new dashboard of a plugin for a project was requested or made, or could not be made.
 */
final readonly class PluginDashboardChanged implements PluginEvent
{
    public function __construct(public string $pluginId, public string $dashboardId) {}
}
