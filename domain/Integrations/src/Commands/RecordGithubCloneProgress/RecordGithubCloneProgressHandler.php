<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class RecordGithubCloneProgressHandler extends IntegrationCommandHandler
{
    public function __construct(#[Resolver]
        private GithubImportResolver $githubImportResolver) {}

    public function handle(RecordGithubCloneProgressCommand $command): bool
    {
        $import = $this->githubImportResolver->forAnyoneWithId($command->importId)->optional()->resolve();

        return $import->isDefined() && $import->get()->recordProgress($command->progress);
    }
}
