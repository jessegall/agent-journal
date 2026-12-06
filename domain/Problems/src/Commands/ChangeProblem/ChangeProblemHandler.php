<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ChangeProblem;

use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Support\ProblemPreferenceSet;

/**
 * Runs the owner's action: a row action on the version they saw, refused when it changed since, or a bulk action;
 * the remedy is always the server's own, never text from the request.
 */
final readonly class ChangeProblemHandler extends ProblemCommandHandler
{
    public function __construct(private ProblemPreferenceSet $preferences) {}

    public function handle(ChangeProblemCommand $command): void
    {
        $command->change->apply($this->preferences, $command->dispatchedBy());
    }
}
