<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Plugins\Models\Plugin;

/**
 * Something happened to a plugin, its releases or the projects it is chosen for.
 */
#[PlacedIn(Plugin::class, 'pluginId')]
interface PluginEvent extends BusMessage
{
    /**
     * The id of the plugin the event is about.
     */
    public string $pluginId { get; }
}
