<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * An agent that waits in line for a place to run a process, since the oldest process it has there.
 */
final class QueuedAgentData extends JournalData
{
    /**
     * @param  string  $actorId
     * @param  Option<string>  $nativeSubagentKey  the native child of the actor that waits; none for the actor itself
     * @param  string  $subject  what the actor's run works on, such as an inbox
     * @param  int  $minutesWaiting
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly Option $nativeSubagentKey,
        public readonly string $subject,
        public readonly int $minutesWaiting,
    ) {}
}
