<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\MountsRefused;
use App\Deprecated\Projects\Contracts\ProjectCheckoutStore;
use App\Deprecated\Projects\Data\CloneProgressData;
use App\Deprecated\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use Domain\Integrations\Commands\FailGithubClone\FailGithubCloneCommand;
use Domain\Integrations\Commands\FinishGithubClone\FinishGithubCloneCommand;
use Domain\Integrations\Commands\RecordGithubCloneProgress\RecordGithubCloneProgressCommand;
use Domain\Integrations\Commands\StartGithubClone\StartGithubCloneCommand;
use Domain\Integrations\Data\GithubRepository;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Domain\Integrations\Support\GithubRepositoryClient;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Clones a picked repository once the agent daemon holds its managed folder: GitHub confirms the repository again, a
 * one-clone credential is minted and only its digest kept, and the folder manager clones through the journal's relay,
 * so the GitHub token never leaves the journal.
 *
 * @deprecated
 */
final class CloneGithubRepository implements ShouldQueueAfterCommit
{
    /**
     * The name the clone's commands run under as the journal's own work.
     */
    public const string WORK = 'repository clone';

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
        ProjectCheckoutStore $checkouts,
        GithubRepositoryClient $repositories,
        JournalCommandDispatcher $commands,
    ): void {
        $found = GithubImportResolver::option($this->importId)->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $import = $found->get();

        if ($import->status !== GithubImportStatus::Waiting) {
            return;
        }

        if (! $checkouts->isBound($import->export_id)) {
            $hasUsedEveryTry = $this->attempts() >= $this->tries;

            if ($hasUsedEveryTry) {
                $this->settle($commands, new FailGithubCloneCommand($import->id, 'folder_not_bound'));
            } else {
                $this->release(self::BIND_WAIT_SECONDS);
            }

            return;
        }

        try {
            $repository = $repositories->picked($import->owningActor(), $import->repository_id, $import->full_name);
        } catch (GithubTokenRefused|IntegrationNotConnected|CredentialUnreadable) {
            $this->settle($commands, new FailGithubCloneCommand($import->id, GithubImport::GITHUB_REFUSED));

            return;
        }

        $this->cloneRepository($import, $repository, $checkouts, $commands);
    }

    private function cloneRepository(
        GithubImport $import,
        GithubRepository $repository,
        ProjectCheckoutStore $checkouts,
        JournalCommandDispatcher $commands,
    ): void {
        $random = random_bytes(32);
        $credential = bin2hex($random);
        $digest = hash('sha256', $credential);

        $refusal = $this->settle($commands, new StartGithubCloneCommand($import->id, $digest));

        if ($refusal !== null) {
            return;
        }

        $relayPath = "/integrations/github/clones/{$import->id}/repository.git";
        $origin = "https://github.com/{$repository->fullName}.git";
        $authorization = "Authorization: Bearer {$credential}";

        try {
            $receipt = $checkouts->cloneInto(
                $import->export_id,
                $import->id,
                $relayPath,
                $authorization,
                $origin,
                fn (string $output) => $this->observe($commands, $output),
            );
        } catch (ImageBuildFailed|MountsRefused|ProjectFolderReceiptMissing|ProjectFolderRefused) {
            $this->settle($commands, new FailGithubCloneCommand($import->id, 'clone_unavailable'));

            return;
        }

        if ($receipt->diagnostic !== null) {
            $this->settle($commands, new FailGithubCloneCommand($import->id, $receipt->diagnostic, $receipt->details));

            return;
        }

        $this->settle($commands, new FinishGithubCloneCommand($import->id));
    }

    private function observe(JournalCommandDispatcher $commands, string $output): bool
    {
        $foundImport = GithubImportResolver::option($this->importId)->resolve();

        if ($foundImport->isEmpty()) {
            return false;
        }

        $import = $foundImport->get();

        if ($import->status !== GithubImportStatus::Cloning) {
            return false;
        }

        $hasNoProgressLine = preg_match_all('/^PROGRESS ([0-9]{1,3}) ([0-9.]+ [KMG]?i?B)$/m', $output, $matches) === 0;

        if ($hasNoProgressLine) {
            return true;
        }

        $percent = (int) end($matches[1]);
        $received = (string) end($matches[2]);

        $isProgressUnchanged = $import->progress_percent === $percent && $import->progress_received === $received;

        if ($isProgressUnchanged) {
            return true;
        }

        $progress = CloneProgressData::from(['percent' => $percent, 'received' => $received]);

        $record = new RecordGithubCloneProgressCommand($this->importId, $progress);

        return $commands->run(self::WORK, $record)->get();
    }

    private function settle(
        JournalCommandDispatcher $commands,
        StartGithubCloneCommand|FinishGithubCloneCommand|FailGithubCloneCommand $command,
    ): GithubImportRefused|null {
        try {
            $commands->run(self::WORK, $command);
        } catch (GithubImportRefused $refusal) {
            return $refusal;
        }

        return null;
    }
}
