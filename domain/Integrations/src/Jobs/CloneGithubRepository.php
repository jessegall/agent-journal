<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Bus\Routines\RoutineQueue;
use App\Projects\Contracts\ProjectCheckoutStore;
use Domain\Integrations\Commands\FailGithubClone\FailGithubCloneCommand;
use Domain\Integrations\Commands\StartGithubClone\StartGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\GithubCloneAccess;
use Domain\Integrations\Support\GithubCloneCompletion;
use Domain\Integrations\Support\GithubRepositoryReader;
use Domain\Integrations\Support\ReadGithubClone;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * Clones a picked repository once the agent daemon holds its managed folder: GitHub confirms the repository again, a
 * one-clone credential is minted and only its digest kept, and the folder manager clones through the journal's relay,
 * so the GitHub token never leaves the journal.
 */
final class CloneGithubRepository implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * How long to wait between looks at whether the updater bound the folder: it binds on its next round.
     */
    private const int BIND_WAIT_SECONDS = 10;

    private const int RESULT_WAIT_SECONDS = 2;

    /**
     * How many looks it takes before the clone gives up on the folder: a quarter of an hour.
     */
    public int $tries = 90;

    public function __construct(public readonly string $importId) {}

    public function handle(
        ProjectCheckoutStore $checkouts,
        GithubRepositoryReader $repositories,
        JournalCommandDispatcher $commands,
        RoutineQueue $routines,
        GithubCloneAccess $credentials,
        GithubCloneCompletion $completion,
        Dispatcher $jobs,
    ): void {
        $import = ReadGithubClone::forId($this->importId);

        if ($import === null) {
            return;
        }

        if ($this->hasRunningClone($import)) {
            $this->finishLater($import, $completion, $jobs);

            return;
        }

        if ($import->status !== GithubImportStatus::Waiting) {
            return;
        }

        if ($this->prepareClone($import, $checkouts, $repositories, $commands, $routines)) {
            $this->startRoutine($import, $credentials, $commands, $jobs);
        }
    }

    private function startRoutine(
        GithubImport $import,
        GithubCloneAccess $credentials,
        JournalCommandDispatcher $commands,
        Dispatcher $jobs,
    ): void {
        $generation = (string) Str::ulid();
        $digest = $credentials->digest($import->id, $generation);
        $start = new StartGithubCloneCommand($import->id, $digest, $generation);

        if ($this->settle($commands, $start) === null) {
            $this->queueResult($jobs);
        }
    }

    private function finishLater(GithubImport $import, GithubCloneCompletion $completion, Dispatcher $jobs): void
    {
        try {
            $completion->consume($import);
        } catch (RoutineActionWaiting) {
            $this->queueResult($jobs);
        }
    }

    private function queueResult(Dispatcher $jobs): void
    {
        $jobs->dispatch(new self($this->importId)->delay(self::RESULT_WAIT_SECONDS));
    }

    private function settle(
        JournalCommandDispatcher $commands,
        StartGithubCloneCommand|FailGithubCloneCommand $command,
    ): GithubImportRefused|null {
        try {
            $commands->runAsJournal(CommandEntry::DriverWorker, 'repository clone', $command);
        } catch (GithubImportRefused $refusal) {
            return $refusal;
        }

        return null;
    }

    private function prepareClone(
        GithubImport $import,
        ProjectCheckoutStore $checkouts,
        GithubRepositoryReader $repositories,
        JournalCommandDispatcher $commands,
        RoutineQueue $routines,
    ): bool {
        if (! $checkouts->isBound($import->export_id)) {
            $this->waitForFolder($import, $commands);

            return false;
        }

        if (! $this->checkRepository($import, $repositories, $commands)) {
            return false;
        }

        if (! $routines->isEnabled()) {
            $this->release(self::BIND_WAIT_SECONDS);

            return false;
        }

        return true;
    }

    private function waitForFolder(GithubImport $import, JournalCommandDispatcher $commands): void
    {
        if ($this->hasSpentAttempts()) {
            $this->settle($commands, new FailGithubCloneCommand($import->id, 'folder_not_bound'));

            return;
        }

        $this->release(self::BIND_WAIT_SECONDS);
    }

    private function checkRepository(
        GithubImport $import,
        GithubRepositoryReader $repositories,
        JournalCommandDispatcher $commands,
    ): bool {
        try {
            $repositories->picked($import->owningActor(), $import->repository_id, $import->full_name);
        } catch (GithubTokenRefused|IntegrationNotConnected|CredentialUnreadable) {
            $this->settle($commands, new FailGithubCloneCommand($import->id, GithubImport::GITHUB_REFUSED));

            return false;
        }

        return true;
    }

    private function hasSpentAttempts(): bool
    {
        return $this->attempts() >= $this->tries;
    }

    private function hasRunningClone(\Domain\Integrations\Models\GithubImport $import): bool
    {
        return $import->status === GithubImportStatus::Cloning && $import->clone_run_id !== null;
    }
}
