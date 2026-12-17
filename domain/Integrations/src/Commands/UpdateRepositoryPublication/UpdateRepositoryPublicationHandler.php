<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryPublication;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\ProjectsApi;

#[Handles(UpdateRepositoryPublicationCommand::class)]
final readonly class UpdateRepositoryPublicationHandler extends CommandHandler
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The publication with its new status; once its repository is made, the project's remote is that repository.
     */
    public function handle(
        RepositoryPublication $publication,
        UpdateRepositoryPublicationData $data,
    ): RepositoryPublication {
        $publication->updateWith($data);

        foreach ($publication->remoteAddress() as $remote) {
            $this->projects->update($publication->project_id, UpdateProjectData::withRemote($remote));
        }

        return $publication;
    }
}
