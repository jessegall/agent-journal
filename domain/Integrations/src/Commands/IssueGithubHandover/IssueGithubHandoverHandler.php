<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\IssueGithubHandover;

use App\Bus\Contracts\CommandHandler;
use Domain\Integrations\Models\GithubHandover;

final readonly class IssueGithubHandoverHandler implements CommandHandler
{
    public function handle(IssueGithubHandoverCommand $command): string
    {
        return GithubHandover::create($command->dispatchedBy(), $command->codeDigest)->id;
    }
}
