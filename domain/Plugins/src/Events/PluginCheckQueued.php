<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A check run of a plugin was queued and starts once a worker takes it.
 */
final readonly class PluginCheckQueued implements PluginRunEvent
{
    public function __construct(public string $pluginId, public string $runId) {}
}
