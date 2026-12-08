<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyPassedStops;

use App\Access\Contracts\CleanupAdmission;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Certifies a bounded batch of passed, uncertified stops under the engine's hooks.certify grant.
 */
final readonly class CertifyPassedStopsHandler implements CommandHandler
{
    /**
     * @param  StopCheckResolver<Collection<int, StopCheck>>  $checks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(StopCheckResolver::CERTIFICATION_BATCH)]
        private StopCheckResolver $checks,

        // ----------[ Dependencies ]----------

        private CleanupAdmission $access,

    ) {}

    public function handle(CertifyPassedStopsCommand $command): void
    {
        $this->access->assertCleanupGranted(CertifyPassedStopsCommand::CLEANUP_SCOPE);

        foreach ($this->checks->resolve() as $attempt) {
            $attempt->certify();
        }
    }
}
