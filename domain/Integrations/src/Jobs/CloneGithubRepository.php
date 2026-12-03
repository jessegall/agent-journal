<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Projects\Contracts\ProjectCheckouts;
use Domain\Integrations\Commands\FailGithubClone\FailGithubCloneCommand;
use Domain\Integrations\Commands\FinishGithubClone\FinishGithubCloneCommand;
use Domain\Integrations\Commands\StartGithubClone\StartGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\GithubRepositories;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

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

    /**
     * How many looks it takes before the clone gives up on the folder: a quarter of an hour.
     */
    public int $tries = 90;

    public function __construct(public readonly string $importId) {}

    public function handle(
        ProjectCheckouts $checkouts,
        GithubRepositories $repositories,
        JournalCommands $commands,
    ): void {
        $import = GithubImport::findOfAnyone($this->importId);

        if ($import === null || $import->status !== GithubImportStatus::Waiting) {
            return;
        }

        if (! $checkouts->isBound($import->export_id)) {
            $this->release(self::BIND_WAIT_SECONDS);

            return;
        }

        try {
            $repository = $repositories->picked($import->owningActor(), $import->repository_id, $import->full_name);
        } catch (GithubTokenRefused|IntegrationNotConnected|CredentialUnreadable) {
            $this->settle($commands, new FailGithubCloneCommand($import->id, 'github_refused'));

            return;
        }

        $credential = bin2hex(random_bytes(32));
        $digest = hash('sha256', $credential);
        $this->settle($commands, new StartGithubCloneCommand($import->id, $digest));

        $relayPath = "/integrations/github/clones/{$import->id}/repository.git";
        $origin = "https://github.com/{$repository->fullName}.git";
        $authorization = "Authorization: Bearer {$credential}";
        $receipt = $checkouts->cloneInto($import->export_id, $import->id, $relayPath, $authorization, $origin);

        if ($receipt->diagnostic !== null) {
            $this->settle($commands, new FailGithubCloneCommand($import->id, $receipt->diagnostic));

            return;
        }

        $this->settle($commands, new FinishGithubCloneCommand($import->id));
    }

    private function settle(
        JournalCommands $commands,
        StartGithubCloneCommand|FinishGithubCloneCommand|FailGithubCloneCommand $command,
    ): void {
        $commands->runAsJournal(CommandEntry::DriverWorker, 'repository clone', $command);
    }
}
