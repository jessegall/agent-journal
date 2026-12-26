<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * An update check of a plugin started or ended.
 */
final readonly class PluginUpdateCheckChanged implements PluginUpdateEvent
{
    public function __construct(public string $pluginId) {}
}
