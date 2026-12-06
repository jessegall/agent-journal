<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGithubAccount;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Generator;

#[AtomicChildren('connecting is the account holding the owner\'s credential')]
final readonly class ConnectGithubAccountHandler extends IntegrationCommandHandler
{
    /**
     * @return Generator<int, HoldGithubCredentialCommand, string, string>
     */
    public function handle(ConnectGithubAccountCommand $command): Generator
    {
        return (yield from Child::run(new HoldGithubCredentialCommand($command->dispatchedBy(), $command->credential)))->get();
    }
}
