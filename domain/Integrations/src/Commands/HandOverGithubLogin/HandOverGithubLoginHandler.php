<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Bus\Attributes\AtomicChildren;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Generator;

#[AtomicChildren('the handover is spent only with the account holding its credential')]
final readonly class HandOverGithubLoginHandler extends IntegrationCommandHandler
{
    /**
     * @return Generator<int, HoldGithubCredentialCommand, string, string>
     *
     * @throws GithubHandoverRefused when no live handover waits for the code
     */
    public function handle(HandOverGithubLoginCommand $command): Generator
    {
        $handover = GithubHandover::findWaitingByDigest($command->codeDigest)
            ?? throw GithubHandoverRefused::codeUnknown();

        $handover->handOver();

        return yield new HoldGithubCredentialCommand($handover->owningActor(), $command->credential);
    }
}
