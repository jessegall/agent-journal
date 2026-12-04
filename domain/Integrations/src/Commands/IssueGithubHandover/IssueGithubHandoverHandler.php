<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\IssueGithubHandover;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubHandover;

final readonly class IssueGithubHandoverHandler extends IntegrationCommandHandler
{
    public function handle(IssueGithubHandoverCommand $command): string
    {
        return GithubHandover::create($command->dispatchedBy(), $command->codeDigest)->id;
    }
}
