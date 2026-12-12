<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A script was run on the cases of a test.
 */
final readonly class ScriptTestRunCreated implements ScriptEvent
{
    public function __construct(public string $scriptId, public string $testRunId) {}
}
