<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A script was compiled again with the words the journal holds now.
 */
final readonly class ScriptCompiled implements ScriptEvent
{
    public function __construct(public string $scriptId) {}
}
