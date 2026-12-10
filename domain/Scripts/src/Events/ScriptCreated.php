<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A script was saved.
 */
final readonly class ScriptCreated implements ScriptEvent
{
    public function __construct(public string $scriptId) {}
}
