<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Child;
use App\Bus\Enums\CommandEntry;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(GithubHandover::class, [
    new PredicateScope('acrossActors'),
    new PredicateScope('waitingOn', new Bind('codeDigest')),
])]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::GithubHandover, 'github handover')]

final readonly class HandOverGithubLoginHandler extends IntegrationCommandHandler
{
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
        $handover = $this->handover->resolve();

        $handover->handOver();

        return yield from Child::result(new HoldGithubCredentialCommand($handover->owningActor(), $command->credential));
    }
}
