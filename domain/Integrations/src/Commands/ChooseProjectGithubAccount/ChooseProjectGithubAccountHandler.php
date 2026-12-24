<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ChooseProjectGithubAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Support\RepositoryPreviewReader;

#[Handles(ChooseProjectGithubAccountCommand::class)]
final readonly class ChooseProjectGithubAccountHandler extends CommandHandler
{
    public function __construct(
        private RepositoryPreviewReader $previews,
    ) {}

    /**
     * Gives the project the account; refused for an account of somebody else and for one that cannot read the project's
     * repository.
     */
    public function handle(
        ChooseProjectGithubAccountCommand $command,
        IntegrationAccount $account,
        Actor $actor,
    ): ProjectGithubAccount {
        $chosen = ProjectGithubAccount::query()->forProject($command->projectId)->sole();

        $preview = $this->previews->previewOf(
            $account->githubReferenceFor($actor),
            $account->secretOwner(),
            $chosen->repository,
        );

        return ProjectGithubAccount::create($account, $command->projectId, $preview->repository);
    }
}
