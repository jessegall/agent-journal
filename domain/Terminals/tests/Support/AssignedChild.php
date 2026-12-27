<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

/**
 * A child agent of the tests with work of its parent, and the chat of the two.
 */
final readonly class AssignedChild
{
    public function __construct(public string $agentId, public string $inboxId) {}
}
