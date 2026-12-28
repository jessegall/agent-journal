<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Segments of a shell line stopped, all those an actor ran in one report. They change no process by themselves, so no page
 * reads its processes again for them.
 */
final readonly class LineSegmentsStopped implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  array<string, int>  $exitCodes  by the id of the segment
     * @param  list<string>  $endingCallIds  the tool calls whose command was asked to end
     */
    public function __construct(public string $actorId, public array $exitCodes, public array $endingCallIds = []) {}
}
