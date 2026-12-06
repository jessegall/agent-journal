<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Actors\ActorReference;
use App\Bus\Command;
use App\Projects\Contracts\RepositoryAccountSource;
use App\Projects\Data\CloneProgressData;
use App\Projects\Data\RepositoryAccountData;
use App\Projects\Data\RepositoryImportData;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\ImportGithubRepository\ImportGithubRepositoryCommand;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Domain\Integrations\Resources\GithubImportResource;
use Spatie\LaravelData\Optional;

/**
 * The owner's connected GitHub account for the Add project dialog, with the Integrations page to connect or change it.
 */
final readonly class GithubRepositoryAccountSource implements RepositoryAccountSource
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private GithubImportResolver $import,

        #[Resolver]
        private IntegrationAccountResolver $account,

        // ----------[ Dependencies ]----------

        private GithubRepositoryReader $repositories,

    ) {}

    public function reservedExports(ActorReference $owner, array $exports): array
    {
        return $this->import->reservedExports($owner, $exports)->resolve();
    }

    public function github(ActorReference $owner): RepositoryAccountData
    {
        $found = $this->account->githubFor($owner)->optional()->resolve();
        $connectHref = route('integrations.list', absolute: false);

        if ($found->isEmpty()) {
            $tokenAddress = route('integrations.github-token', absolute: false);
            $handoverAddress = route('integrations.github-handovers', absolute: false);

            return RepositoryAccountData::connectable($connectHref, $tokenAddress, $handoverAddress);
        }

        $account = $found->get();
        $importAddress = route('integrations.github-imports', absolute: false);
        $import = $this->import->latestFor($owner)->optional()->resolve();
        $latest = $import->map($this->latestImportView(...))->getOrCall(Optional::create(...));

        return RepositoryAccountData::connectedAs($account->login, $connectHref, $importAddress, $latest);
    }

    public function githubRepositories(ActorReference $owner, RepositoryPageInput $input): RepositoryPageData
    {
        if ($this->account->githubFor($owner)->optional()->resolve()->isEmpty()) {
            return RepositoryPageData::none($input->page, $input->words);
        }

        return $this->repositories->page($owner, $input->page, $input->words);
    }

    private function importView(GithubImportResource $import): RepositoryImportData
    {
        $progress = Optional::create();

        if ($import->progressPercent !== null && $import->progressReceived !== null) {
            $progress = CloneProgressData::from([
                'percent' => $import->progressPercent,
                'received' => $import->progressReceived,
            ]);
        }

        $stop = Optional::create();

        if (! $import->status->hasEnded()) {
            $stop = route('integrations.github-cancel-import', ['import' => $import->id], false);
        }

        return RepositoryImportData::from([
            'id' => $import->id,
            'repositoryId' => $import->repositoryId,
            'fullName' => $import->fullName,
            'folder' => $import->exportId,
            'status' => $import->status->value,
            'hasEnded' => $import->status->hasEnded(),
            'failure' => $import->failure,
            'failureOutput' => $import->failureOutput === null ? [] : $import->failureOutput->lines,
            'progress' => $progress,
            'stopAddress' => $stop,
        ]);
    }

    public function githubImport(string $repositoryId, string $fullName): Command
    {
        return new ImportGithubRepositoryCommand($repositoryId, $fullName);
    }

    private function latestImportView(GithubImport $import): RepositoryImportData
    {
        $resource = $import->asResource();

        return $this->importView($resource);
    }
}
