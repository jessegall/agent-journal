<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGithubAccount;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Support\Data\RecordIdentity;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Generator;

#[Atomic]
final readonly class ConnectGithubAccountHandler extends IntegrationCommandHandler
{
    /**
     * @return Generator<int, HoldGithubCredentialCommand, mixed, RecordIdentity>
     */
    public function handle(ConnectGithubAccountCommand $command): Generator
    {
        return yield from Child::result(new HoldGithubCredentialCommand($command->actor(), $command->credential));
    }
}
