<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Projects\Data\CloneProgressData;
use App\Deprecated\Projects\Data\RepositoryAccountData;
use App\Deprecated\Projects\Data\RepositoryImportData;
use App\Deprecated\Projects\Data\RepositoryPageData;
use App\Deprecated\Projects\Data\RepositoryPageInput;
use Domain\Integrations\Commands\ImportGithubRepository\ImportGithubRepositoryCommand;
use Domain\Integrations\Http\Support\GithubDeviceLogin;
use Domain\Integrations\Http\Support\LocalGithubLogin;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resolvers\ConnectedGithubAccountResolver;
use Domain\Integrations\Resolvers\LatestGithubImportResolver;
use Domain\Integrations\Resolvers\ReservedExportResolver;
use Domain\Integrations\Resources\GithubImportResource;
use Spatie\LaravelData\Optional;

/**
 * The owner's connected GitHub account for the Add project dialog, with the Integrations page to connect or change it.
 *
 * @deprecated
 */
final readonly class GithubRepositoryAccountSource implements RepositoryAccountSource
{
    public function __construct(
        private GithubRepositoryClient $repositories,
        private GithubDeviceLogin $device,
        private LocalGithubLogin $local,
        private AppContext $installation,
    ) {}

    public function reservedExports(ActorReference $owner, array $exports): array
    {
        return ReservedExportResolver::among($owner, $exports)->resolve();
    }

    public function github(ActorReference $owner): RepositoryAccountData
    {
        $found = ConnectedGithubAccountResolver::of($owner)->resolve();
        $href = route('integrations.list', absolute: false);

        if ($found->isEmpty()) {
            return $this->connectionChoices($href);
        }

        return $this->connectedAs($owner, $found->get(), $href);
    }

    private function connectedAs(
        ActorReference $owner,
        IntegrationAccount $account,
        string $href,
    ): RepositoryAccountData {
        $importAddress = route('integrations.github-imports', absolute: false);
        $import = LatestGithubImportResolver::of($owner)->resolve();
        $latest = $import->map($this->latestImportView(...))->getOrCall(Optional::create(...));

        return RepositoryAccountData::connectedAs($account->login, $href, $importAddress, $latest);
    }

    private function connectionChoices(string $href): RepositoryAccountData
    {
        $tokenAddress = route('integrations.github-token', absolute: false);
        $handoverAddress = Optional::create();
        $signInAddress = Optional::create();
        $pollAddress = Optional::create();
        $cancelAddress = Optional::create();
        $localAddress = Optional::create();

        if ($this->installation->isHosted()) {
            $handoverAddress = route('integrations.github-handovers', absolute: false);
        }

        if ($this->device->isAvailable()) {
            $signInAddress = route('integrations.github-sign-in', absolute: false);
            $pollAddress = route('integrations.github-sign-in-poll', absolute: false);
            $cancelAddress = route('integrations.github-sign-in-cancel', absolute: false);
        }

        if ($this->local->isAvailable()) {
            $localAddress = route('integrations.github-local-cli', absolute: false);
        }

        return RepositoryAccountData::connectable(
            $href,
            $tokenAddress,
            $handoverAddress,
            $signInAddress,
            $pollAddress,
            $cancelAddress,
            $localAddress,
        );
    }

    public function githubRepositories(ActorReference $owner, RepositoryPageInput $input): RepositoryPageData
    {
        if (ConnectedGithubAccountResolver::of($owner)->resolve()->isEmpty()) {
            return RepositoryPageData::none($input->page, $input->words);
        }

        return $this->repositories->page($owner, $input->page, $input->words);
    }

    private function importView(GithubImportResource $import): RepositoryImportData
    {
        $progress = Optional::create();

        if ($this->hasCloneProgress($import)) {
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

    public function importRepository(string $repositoryId, string $fullName): Command
    {
        return new ImportGithubRepositoryCommand($repositoryId, $fullName);
    }

    private function latestImportView(GithubImport $import): RepositoryImportData
    {
        $resource = $import->asResource();

        return $this->importView($resource);
    }

    private function hasCloneProgress(GithubImportResource $import): bool
    {
        return $import->progressPercent !== null && $import->progressReceived !== null;
    }
}
