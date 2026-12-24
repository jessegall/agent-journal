<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * An agent started a command that keeps running while it goes on.
 */
final readonly class BackgroundProcessCreated implements ProcessEvent, ProcessLineEvent
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  bool  $isOfSubagent  whether a native child of the agent started it
     */
    public function __construct(public string $processId, public string $actorId, public bool $isOfSubagent) {}
}
