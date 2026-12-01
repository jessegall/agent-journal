<?php

declare(strict_types=1);

namespace App\Problems\Values;

/**
 * An existing agent the owner picked to help, with the session the picker showed it running; none when it ran none.
 */
final readonly class ProblemHelpRecipient
{
    public function __construct(
        public string $actorId,
        public string|null $expectedSessionId,
    ) {}
}
