<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Enums\MissingToolAnswer;
use Domain\Plugins\Events\CopiedToolRan;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Ends the calls that wait for the files of a copy, each once, with the text its agent gets.
 */
final readonly class CopyCallEnder
{
    public function __construct(private CopyRequests $requests, private Dispatcher $events) {}

    /**
     * Ends the call with what the tool printed.
     */
    public function endWith(string $processId, string $printed): void
    {
        if (blank($printed)) {
            $this->endWithout($processId, MissingToolAnswer::NothingPrinted);

            return;
        }

        $this->end($processId, $printed);
    }

    /**
     * Ends the call with the reason why the tool gave no answer.
     */
    public function endWithout(string $processId, MissingToolAnswer $reason): void
    {
        $this->end($processId, $reason->prompt());
    }

    /**
     * Ends the call of the process with the text; nothing for a call that no longer waits.
     */
    private function end(string $processId, string $text): void
    {
        foreach ($this->requests->take($processId) as $call) {
            $this->events->dispatch(new CopiedToolRan($processId, $call->actorId, $text));
        }
    }
}
