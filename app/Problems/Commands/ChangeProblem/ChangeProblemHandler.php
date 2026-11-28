<?php

declare(strict_types=1);

namespace App\Problems\Commands\ChangeProblem;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Problems\Enums\ProblemBulkAction;
use App\Problems\Enums\ProblemRowActionType;
use App\Problems\ProblemPreferences;
use App\Problems\ProblemRepairs;
use Carbon\CarbonImmutable;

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
        $change = $command->change;
        $key = $this->keys->requireFor(ChangeProblemCommand::class);

        if ($change instanceof ProblemBulkAction) {
            match ($change) {
                ProblemBulkAction::FixAll => $this->repairs->queueAll($owner, $key),
                ProblemBulkAction::ShowAll => $this->preferences->showAll($owner),
            };

            return;
        }

        match ($change->action) {
            ProblemRowActionType::Fix => $this->repairs->start($change->version, $key, CarbonImmutable::now()),
            ProblemRowActionType::AutoFix => $this->repairs->confirmRule($owner, $change->version, $key),
            ProblemRowActionType::Ignore => $this->preferences->ignore($owner, $change->version),
            ProblemRowActionType::Show => $this->preferences->show($owner, $change->version),
        };
    }
}
