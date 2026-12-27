<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

/**
 * What the journal keeps of a turn that ended, beside what its driver reported.
 */
final readonly class EndedTurn
{
    /**
     * @param  list<string>  $refusedStopTexts  what the agent wrote at each stop the journal refused, in order
     * @param  bool  $hasJustReplied  whether it answered in the journal with its tool and did no other work since: what
     *                                it closed with then only repeats that it answered, and is no part of its reply
     * @param  array<string, int>  $lengthsInMessages  how much of each text stands in a message already, in bytes, by
     *                                                 the id of the text
     */
    public function __construct(
        public array $refusedStopTexts = [],
        public bool $hasJustReplied = false,
        public array $lengthsInMessages = [],
    ) {}
}
