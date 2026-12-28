<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Data\ProcessActivityData;

/**
 * A review of a running background command was requested from its agent.
 */
final readonly class ProcessReviewRequested implements ProcessEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $subject  what the agent's run works on, such as an inbox
     * @param  string  $name  the words the process is shown by
     * @param  ProcessActivityData  $activity
     * @param  int  $stopsAfterMinutes  without a reply
     * @param  bool  $isOfNative  whether a native child of the agent runs it
     * @param  bool  $isRepeated  whether a review of it was requested before
     * @param  Option<int>  $number
     */
    public function __construct(
        public string $processId,
        public string $actorId,
        public string $subject,
        public string $name,
        public ProcessActivityData $activity,
        public int $stopsAfterMinutes,
        public bool $isOfNative,
        public bool $isRepeated,
        public Option $number = new None(),
    ) {}
}
