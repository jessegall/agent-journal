<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartRepositoryReimport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Domain\Projects\Contracts\ProjectsApi;
use Generator;

#[Handles(StartRepositoryReimportCommand::class)]
final readonly class StartRepositoryReimportHandler extends CommandHandler
{
    public function __construct(
        private RepositoryPreviewReader $previews,
        private ProjectsApi $projects,
    ) {}

    /**
     * Makes, in one transaction, a new volume of the failed import's project for this try, the work of filling it and the
     * import of the newest commit of the same branch, and yields the job that clones it; a failure that is no longer the
     * project's newest import is refused and the whole transaction with it.
     *
     * @param  RepositoryImport  $import
     * @param  Actor  $actor
     * @return Generator<int, mixed, mixed, RepositoryImport>
     */
    public function handle(RepositoryImport $import, Actor $actor): Generator
    {
        $projectId = $import->project_id->get();
        $account = $import->account;

        $preview = $this->previews->previewOf(
            $account->githubReference(),
            $account->secretOwner(),
            $import->repository,
            new Some($import->branch),
        );

        $fill = $this->projects->startImportAgain($projectId);

        $again = RepositoryImport::createRetryOf($import, $actor, $fill, $preview);

        yield new CloneRepository($again->id);

        return $again;
    }
}
