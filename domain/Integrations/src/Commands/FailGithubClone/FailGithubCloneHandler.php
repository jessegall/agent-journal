<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FailGithubClone;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class FailGithubCloneHandler extends IntegrationCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private GithubImportResolver $import,

    ) {}

    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FailGithubCloneCommand $command): void
    {
        $refusal = GithubImportRefused::ended($command->importId);
        $import = $this->import->forAnyoneWithId($command->importId)->resolveOrThrow($refusal);

        $import->fail($command->failure, $command->details);
    }
}
