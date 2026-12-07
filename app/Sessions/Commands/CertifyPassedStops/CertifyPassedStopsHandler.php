<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyPassedStops;

use App\Access\Contracts\CleanupAdmission;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(StopCheck::class, new PredicateScope('certificationBatch'))]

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

        #[Resolve(Resolve::COLLECTION)]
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
