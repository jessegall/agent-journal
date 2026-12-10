<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGithubAccount;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class ConnectGithubAccountHandler extends IntegrationCommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, HoldGithubCredentialCommand, mixed, RecordIdentity>
     */
    public function handle(ConnectGithubAccountCommand $command): Generator
    {
        return yield from $this->childResult(new HoldGithubCredentialCommand($command->actor(), $command->credential));
    }
}
