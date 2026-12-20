<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryPublication;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Support\RepositoryProjectReader;
use Generator;

#[Handles(CreateRepositoryPublicationCommand::class)]
final readonly class CreateRepositoryPublicationHandler extends CommandHandler
{
    public function __construct(private RepositoryProjectReader $projects) {}

    /**
     * The publication, whose repository is made and filled after the commit.
     */
    public function handle(
        CreateRepositoryPublicationCommand $command,
        IntegrationAccount $account,
        Actor $actor,
        CreateRepositoryPublicationData $data,
    ): Generator {
        $project = $this->projects->findOrFail($command->projectId);
        $publication = RepositoryPublication::create($account, $actor, $project, $data);

        yield new PublishRepository($publication->id);

        return $publication;
    }
}
