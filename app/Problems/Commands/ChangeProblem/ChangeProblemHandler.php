<?php

declare(strict_types=1);

namespace App\Problems\Commands\ChangeProblem;

use App\Bus\Contracts\CommandHandler;
use App\Problems\ProblemPreferences;

/**
 * Runs the owner's action: a row action on the version they saw, refused when it changed since, or a bulk action;
 * the remedy is always the server's own, never text from the request.
 */
final readonly class ChangeProblemHandler implements CommandHandler
{
    public function __construct(private ProblemPreferences $preferences) {}

    public function handle(ChangeProblemCommand $command): void
    {
        $command->change->apply($this->preferences, $command->dispatchedBy());
    }
}
