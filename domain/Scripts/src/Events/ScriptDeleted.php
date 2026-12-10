<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A script was deleted.
 */
final readonly class ScriptDeleted implements ScriptEvent
{
    public function __construct(public string $scriptId) {}
}
