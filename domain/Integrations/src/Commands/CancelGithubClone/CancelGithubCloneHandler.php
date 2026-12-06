<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class CancelGithubCloneHandler extends IntegrationCommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private GithubImportResolver $githubImportResolver) {}

    public function handle(CancelGithubCloneCommand $command): void
    {
        $owner = $command->dispatchedBy();
        $import = $this->githubImportResolver->ownedByWithId($owner, $command->importId)->resolve();
        $import->cancel();
    }
}
