<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\CertifyStopVerification;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Support\Exceptions\StopVerificationMissing;
use App\Deprecated\Sessions\Commands\CertifyStopVerification\CertifyStopVerificationCommand;

/**
 * @deprecated
 */
final readonly class CertifyStopVerificationHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AgentSessionResolver $session,

    ) {}

    public function handle(CertifyStopVerificationCommand $command): void
    {
        $stopId = $command->stopId;

        $session = $this->session->byId($command->sessionId)->resolve();

        $missing = StopVerificationMissing::for($stopId);
        $stopVerification = $session->stopVerificationOf($stopId)->getOrThrow($missing);

        $stopVerification->certify();
    }
}
