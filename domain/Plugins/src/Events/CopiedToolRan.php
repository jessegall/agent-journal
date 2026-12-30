<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A tool ran on the copy a machine sent of an agent's files, and printed its answer.
 */
final readonly class CopiedToolRan
{
    public function __construct(public string $processId, public string $callerActorId, public string $text) {}
}
