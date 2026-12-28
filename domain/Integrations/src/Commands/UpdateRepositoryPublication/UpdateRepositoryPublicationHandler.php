<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryPublication;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Projects\Contracts\ProjectsApi;

#[Handles(UpdateRepositoryPublicationCommand::class)]
final readonly class UpdateRepositoryPublicationHandler extends CommandHandler
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The publication with its new status; once its repository is made, the project's remote is that repository, reached
     * with the account it was made with, and stands on the list of each chat that was given the project.
     */
    public function handle(
        RepositoryPublication $publication,
        UpdateRepositoryPublicationData $data,
    ): RepositoryPublication {
        $publication->updateWith($data);

        foreach ($publication->remoteAddress() as $remote) {
            $this->projects->changeRemote($publication->project_id, $remote);

            $this->keepAccountOf($publication);

            foreach (ChatProject::query()->forProject($publication->project_id)->inPartsById() as $given) {
                $given->listRepository($remote);
            }
        }

        return $publication;
    }

    /**
     * Keeps the account the project reaches GitHub with. At another server every account of its user there counts.
     */
    private function keepAccountOf(RepositoryPublication $publication): void
    {
        $account = $publication->account;

        if ($account->isOfGithub()) {
            ProjectGithubAccount::create($account, $publication->project_id, $publication->repository->get());
        }
    }
}
