<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\IssueGithubHandover;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubHandover;

/**
 * @deprecated
 */
final readonly class IssueGithubHandoverHandler extends IntegrationCommandHandler
{
    public function handle(IssueGithubHandoverCommand $command): GithubHandover
    {
        return GithubHandover::create($command->actor(), $command->codeDigest);
    }
}
