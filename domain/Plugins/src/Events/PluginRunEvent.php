<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Something happened to one check of a plugin: it waits, it ended, or a review of it changed.
 */
#[PlacedIn(PluginCheckRun::class, 'runId')]
interface PluginRunEvent extends PluginEvent
{
    public string $runId { get; }
}
