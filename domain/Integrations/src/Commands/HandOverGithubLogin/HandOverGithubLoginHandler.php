<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

final readonly class HandOverGithubLoginHandler extends IntegrationCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  GithubHandoverResolver<GithubHandover>  $handover
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private GithubHandoverResolver $handover,

    ) {}

    /**
     * @return Generator<int, HoldGithubCredentialCommand, mixed, RecordIdentity>
     *
     * @throws GithubHandoverRefused when no live handover waits for the code
     */
    public function handle(HandOverGithubLoginCommand $command): Generator
    {
        $handover = $this->handover->acrossActors()->waitingOn($command->codeDigest)->resolve();

        $handover->handOver();

        return yield from $this->childResult(new HoldGithubCredentialCommand($handover->owningActor(), $command->credential));
    }
}
