<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Support\Exceptions\StopCheckMissing;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;

final readonly class CertifyStopCheckHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentSessionResolver $session,

    ) {}

    public function handle(CertifyStopCheckCommand $command): void
    {
        $stopId = $command->stopId;

        $session = $this->session->resolve();

        $missing = StopCheckMissing::for($stopId);
        $stopCheck = $session->stopCheckOf($stopId)->getOrThrow($missing);

        $stopCheck->certify();
    }
}
