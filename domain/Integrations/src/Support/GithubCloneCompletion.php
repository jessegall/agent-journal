<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Projects\Contracts\ProjectCheckoutStore;
use App\Projects\Contracts\Work\StackTransaction;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use Domain\Integrations\Commands\FailGithubClone\FailGithubCloneCommand;
use Domain\Integrations\Commands\FinishGithubClone\FinishGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Models\GithubImport;

final readonly class GithubCloneCompletion
{
    public function __construct(
        private StackTransaction $transaction,
        private ProjectCheckoutStore $projects,
        private JournalCommandDispatcher $commands,

    ) {}

    /**
     * Settles the import with how its clone ended.
     *
     * @throws RoutineActionWaiting while the clone has not ended yet
     */
    public function consume(GithubImport $requested): void
    {
        $this->transaction->run(fn () => $this->settle($requested));
    }

    private function settle(GithubImport $requested): void
    {
        $import = ReadGithubClone::forId($requested->id);
        $run = $requested->clone_run_id;

        if ($this->hasNoCurrentClone($run, $import)) {
            return;
        }

        $command = $this->commandFor($import, $run);
        $this->commands->runAsJournal(CommandEntry::DriverWorker, 'repository clone', $command);
    }

    private function commandFor(GithubImport $import, string $run): FailGithubCloneCommand|FinishGithubCloneCommand
    {
        try {
            $receipt = $this->projects->cloneResult($import->id, $run);
        } catch (ProjectFolderReceiptMissing) {
            return new FailGithubCloneCommand($import->id, 'clone_unavailable');
        }

        if ($receipt->diagnostic !== null) {
            return new FailGithubCloneCommand($import->id, $receipt->diagnostic, $receipt->details);
        }

        return new FinishGithubCloneCommand($import->id);
    }

    /**
     * @phpstan-assert-if-false !=null $run
     * @phpstan-assert-if-false !=null $import
     */
    private function hasNoCurrentClone(
        string|null $run = null,
        \Domain\Integrations\Models\GithubImport|null $import = null,
    ): bool
    {
        return $run === null || $import === null || $import->clone_run_id !== $run
            || $import->status !== GithubImportStatus::Cloning;
    }
}
