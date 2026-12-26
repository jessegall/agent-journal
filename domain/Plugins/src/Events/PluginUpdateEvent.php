<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Plugins\Models\Plugin;

/**
 * An update check changed for one plugin.
 */
#[PlacedIn(Plugin::class, 'pluginId')]
interface PluginUpdateEvent extends BusMessage
{
    public string $pluginId { get; }
}
