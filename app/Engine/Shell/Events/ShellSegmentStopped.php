<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A wrapped segment of a shell line stopped. It changes no process by itself, so no page reads its processes again for it.
 */
final readonly class ShellSegmentStopped implements BusMessage
{
    /**
     * @param  string  $segmentId
     * @param  int  $exitCode
     * @param  Option<string>  $actorId  the actor that ran it; none for a part the journal no longer knows
     */
    public function __construct(
        public string $segmentId,
        public int $exitCode,
        public Option $actorId = new None(),
    ) {}
}
