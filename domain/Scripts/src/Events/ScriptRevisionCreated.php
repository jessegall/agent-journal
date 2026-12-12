<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A revision of a script was saved from its working copy.
 */
final readonly class ScriptRevisionCreated implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $revisionId) {}
}
