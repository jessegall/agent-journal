<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartRepositoryReimport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\GithubClient;
use Domain\Integrations\Support\IntegrationCredentials;
use Domain\Projects\ProjectsApi;
use Generator;

#[Handles(StartRepositoryReimportCommand::class)]
final readonly class StartRepositoryReimportHandler extends CommandHandler
{
    public function __construct(
        private GithubClient $github,
        private IntegrationCredentials $credentials,
        private ProjectsApi $projects,
    ) {}

    /**
     * Makes, in one transaction, a new volume of the failed import's project for this try, the work of filling it and the
     * import of the repository's newest commit, and yields the job that clones it; a failure that is no longer the
     * project's newest import is refused and the whole transaction with it.
     *
     * @param  RepositoryImport  $import
     * @param  Actor  $actor
     * @return Generator<int, mixed, mixed, RepositoryImport>
     */
    public function handle(RepositoryImport $import, Actor $actor): Generator
    {
        $projectId = $import->project_id->get();
        $newest = RepositoryImport::query()->forProject($projectId)->newestNumberFirst()->firstOrFail();
        $account = $import->account;
        $token = $this->credentials->open($account->githubReference(), $account->secretOwner());
        $values = $this->newestValuesOf($token, $import->repository);
        $fill = $this->projects->reserveImportDestination($projectId);

        $again = RepositoryImport::createRetryOf($import, $newest, $actor, $fill, $values);

        yield new CloneRepository($again->id);

        return $again;
    }

    /**
     * The values of an import of the repository's newest commit.
     */
    private function newestValuesOf(string $token, string $repository): CreateRepositoryImportData
    {
        $preview = $this->github->previewOf($token, $repository);

        return CreateRepositoryImportData::from([
            'repository' => $preview->repository,
            'branch' => $preview->branch,
            'commit' => $preview->commit,
        ]);
    }
}
