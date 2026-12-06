<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\HandOverGithubLogin;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\HoldGithubCredential\HoldGithubCredentialCommand;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Generator;

#[AtomicChildren('the handover is spent only with the account holding its credential')]
final readonly class HandOverGithubLoginHandler extends IntegrationCommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private GithubHandoverResolver $githubHandoverResolver) {}

    /**
     * @return Generator<int, HoldGithubCredentialCommand, string, string>
     *
     * @throws GithubHandoverRefused when no live handover waits for the code
     */
    public function handle(HandOverGithubLoginCommand $command): Generator
    {
        $refusal = GithubHandoverRefused::codeUnknown();
        $handover = $this->githubHandoverResolver->waitingOn($command->codeDigest)->resolveOrThrow($refusal);

        $handover->handOver();

        return (yield from Child::run(new HoldGithubCredentialCommand($handover->owningActor(), $command->credential)))->get();
    }
}
