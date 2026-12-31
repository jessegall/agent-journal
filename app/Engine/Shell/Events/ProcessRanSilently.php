<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A test or build worked while its output stood still, or starts again as a command that did.
 */
final readonly class ProcessRanSilently implements BusMessage
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $subject  what the agent's run works on, such as an inbox
     * @param  string  $name  the words the process is shown by
     * @param  string  $command
     * @param  Option<int>  $number
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $subject,
        public string $name,
        public string $command,
        public Option $number = new None(),
    ) {}
}
