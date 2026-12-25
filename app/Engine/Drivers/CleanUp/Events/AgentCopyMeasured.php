<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The room the copy of a project an agent works in takes was measured, or the copy was removed.
 */
final readonly class AgentCopyMeasured implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  Option<int>  $bytes  none for a copy that was removed
     */
    public function __construct(public string $actorId, public Option $bytes = new None()) {}
}
