<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A script changed.
 */
final readonly class ScriptUpdated implements ScriptEvent
{
    public function __construct(public string $scriptId) {}
}
