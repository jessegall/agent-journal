<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A call that waited for the copy of an agent's files is over: the text is what the tool printed, or why it did not run.
 */
final readonly class CopiedToolRan implements PluginToolEvent
{
    public function __construct(public string $processId, public string $callerActorId, public string $text) {}
}
