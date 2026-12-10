<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyPassedStops;

use App\Access\Contracts\CleanupAdmission;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\CertifyStopVerification\CertifyStopVerificationCommand;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;

/**
 * Certifies a bounded batch of passed, uncertified stops under the engine's hooks.certify grant.
 *
 * @deprecated
 */
#[Atomic]
final readonly class CertifyPassedStopsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('passedUncertifiedStopVerifications')]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private CleanupAdmission $access,

    ) {}

    /**
     * @return Generator<int, CertifyStopVerificationCommand, mixed, void>
     */
    public function handle(CertifyPassedStopsCommand $command): Generator
    {
        $this->access->assertCleanupGranted(CertifyPassedStopsCommand::CLEANUP_SCOPE);

        foreach ($this->sessions->holdingPassedUncertifiedStops()->resolve() as $session) {
            foreach ($session->passedUncertifiedStopVerifications as $attempt) {
                yield new CertifyStopVerificationCommand($session->id, $attempt->stop_id);
            }
        }
    }
}
