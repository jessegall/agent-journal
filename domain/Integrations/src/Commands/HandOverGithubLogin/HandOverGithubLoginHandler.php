<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Support\Resolver\Attributes\Locked;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Generator;

#[AtomicChildren('the handover is spent only with the account holding its credential')]
final readonly class HandOverGithubLoginHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubHandoverResolver<GithubHandover>  $handover
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private GithubHandoverResolver $handover,

    ) {}

    /**
     * @return Generator<int, HoldGithubCredentialCommand, string, string>
     *
     * @throws GithubHandoverRefused when no live handover waits for the code
     */
    public function handle(HandOverGithubLoginCommand $command): Generator
    {
        $refusal = GithubHandoverRefused::codeUnknown();
        $handover = $this->handover->waitingOn($command->codeDigest)->resolveOrThrow($refusal);

        $handover->handOver();

        return (yield from Child::run(new HoldGithubCredentialCommand($handover->owningActor(), $command->credential)))->get();
    }
}
