<?php

declare(strict_types=1);

namespace App\Problems\Commands\ChangeProblem;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Problems\ProblemPreferences;
use App\Problems\ProblemRepairs;

/**
 * Runs the owner's action: a row action on the version they saw, refused when it changed since, or a bulk action;
 * the remedy is always the server's own, never text from the request.
 */
final readonly class ChangeProblemHandler implements CommandHandler
{
    public function __construct(
        private ProblemPreferences $preferences,
        private ProblemRepairs $repairs,
        private RequestKey $keys,
    ) {}

    public function handle(ChangeProblemCommand $command): void
    {
        $owner = $command->dispatchedBy();
        $key = $this->keys->requireFor(ChangeProblemCommand::class);

        $command->change->apply($this->repairs, $this->preferences, $owner, $key);
    }
}
