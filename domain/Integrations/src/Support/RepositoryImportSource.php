<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\EndCloneAttempt\EndCloneAttemptCommand;
use Domain\Integrations\Commands\NoteImportCommit\NoteImportCommitCommand;
use Domain\Integrations\Commands\RenewRepositoryImport\RenewRepositoryImportCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Data\RenewRepositoryImportData;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Dto\CloneAttempt;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Policies\IntegrationAccountPolicy;
use Domain\Projects\Contracts\ImportSource;
use Override;
use SensitiveParameter;

/**
 * Brings a repository of a connected account into a project, cloned with the login of that account.
 */
final readonly class RepositoryImportSource implements ImportSource
{
    private const int EXIT_CLONED = 0;

    private const int EXIT_COMMIT_GONE = 3;

    private const int EXIT_INCOMPLETE = 4;

    public function __construct(
        private RepositoryCopier $copier,
        private GitAttemptRunner $attempts,
        private IntegrationAccountPolicy $accounts,
        private CommandBus $commands,
        private RepositoryPreviewReader $previews,
        private WorkAccess $access,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holds(string $fillId): bool
    {
        return RepositoryImport::query()->forFill($fillId)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function bring(string $fillId, string $volume): Option
    {
        $import = self::importOf($fillId);

        try {
            $this->noteNewestCommit($import);
        } catch (DomainRefusal $refusal) {
            return new Some($refusal->getMessage());
        }

        $start = $this->startClone($import, $volume, ?);
        $exitCode = $this->attempts->run($start, $import->lastContainerName());

        $this->commands->dispatch(new EndCloneAttemptCommand($import->id));

        return self::failureOf($import, $exitCode);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canBringAgain(string $fillId, Actor $actor): bool
    {
        $import = self::importOf($fillId);
        $account = $import->getAccount();

        return $account->canClone() && $this->accounts->use($actor, $account);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function renew(string $failedFillId, string $fillId): void
    {
        $import = self::importOf($failedFillId);

        $data = RenewRepositoryImportData::new($fillId);

        $this->commands->dispatch(new RenewRepositoryImportCommand($import->id, $data));
    }

    /**
     * Reads the newest commit of the branch for an import that has none yet; an empty repository keeps none.
     */
    private function noteNewestCommit(RepositoryImport $import): void
    {
        if ($import->commit->isDefined()) {
            return;
        }

        $permit = $this->access->permitForImport($import);
        $preview = $this->previews->previewOf($permit, $import->repository, $import->branch);

        foreach ($preview->commit as $commit) {
            $this->commands->dispatch(new NoteImportCommitCommand($import->id, $commit));
        }

        $import->refresh();
    }

    /**
     * The import whose project that work fills.
     */
    private static function importOf(string $fillId): RepositoryImport
    {
        return RepositoryImport::query()->forFill($fillId)->oldest('number')->firstOrFail();
    }

    /**
     * Writes the next attempt down and starts its container, whose id it gives.
     */
    private function startClone(
        RepositoryImport $import,
        string $volume,
        #[SensitiveParameter] string $cloneToken,
    ): string {
        $data = StartCloneAttemptData::new(hash('sha256', $cloneToken));

        $this->commands->dispatch(new StartCloneAttemptCommand($import->id, $data));

        $import->refresh();

        return $this->copier->start(new CloneAttempt(
            containerName: $import->containerName(),
            repository: $import->repository,
            branch: $import->branch->get(),
            commit: $import->commit,
            volume: $volume,
            cloneToken: $cloneToken,
        ));
    }

    /**
     * Why the repository was not cloned, by the exit code of the clone; none once it was. The clone checks the commit and
     * branch it left in the volume itself.
     *
     * @param  RepositoryImport  $import
     * @param  int  $exitCode
     * @return Option<string>
     */
    private static function failureOf(RepositoryImport $import, int $exitCode): Option
    {
        return match ($exitCode) {
            self::EXIT_CLONED => new None(),
            self::EXIT_COMMIT_GONE => new Some(__('integrations.clone.commit_gone')),
            self::EXIT_INCOMPLETE => new Some(
                __('integrations.clone.incomplete', ['repository' => $import->repository]),
            ),
            default => new Some(__('integrations.clone.failed')),
        };
    }
}
