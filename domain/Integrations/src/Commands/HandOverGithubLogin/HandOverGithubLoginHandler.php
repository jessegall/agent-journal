<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Generator;

#[Atomic]

final readonly class HandOverGithubLoginHandler extends IntegrationCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  GithubHandoverResolver<GithubHandover>  $handover
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(GithubHandoverResolver::ACROSS_ACTORS, GithubHandoverResolver::WAITING_ON)]
        private GithubHandoverResolver $handover,

    ) {}

    /**
     * @return Generator<int, HoldGithubCredentialCommand, mixed, RecordIdentity>
     *
     * @throws GithubHandoverRefused when no live handover waits for the code
     */
    public function handle(HandOverGithubLoginCommand $command): Generator
    {
        $handover = $this->handover->resolve();

        $handover->handOver();

        return yield from $this->childResult(new HoldGithubCredentialCommand($handover->owningActor(), $command->credential));
    }
}
