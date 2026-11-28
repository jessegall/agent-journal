<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Contracts\ProblemHelpChoice;
use App\Problems\ProblemHelp;

/**
 * An existing agent the owner picked to help, with the session the picker showed it running; none when it ran none.
 */
final readonly class ProblemHelpRecipient implements ProblemHelpChoice
{
    public function __construct(
        public string $actorId,
        public string|null $expectedSessionId,
    ) {}

    public function recipientIn(ProblemHelp $help): ProblemRecipient
    {
        return $help->existingRecipient($this);
    }
}
