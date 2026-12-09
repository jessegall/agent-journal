<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopVerification;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Support\Exceptions\StopVerificationMissing;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;

final readonly class CertifyStopVerificationHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentSessionResolver $session,

    ) {}

    public function handle(CertifyStopVerificationCommand $command): void
    {
        $stopId = $command->stopId;

        $session = $this->session->resolve();

        $missing = StopVerificationMissing::for($stopId);
        $stopVerification = $session->stopVerificationOf($stopId)->getOrThrow($missing);

        $stopVerification->certify();
    }
}
