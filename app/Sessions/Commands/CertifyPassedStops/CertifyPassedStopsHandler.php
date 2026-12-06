<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyPassedStops;

use App\Access\Contracts\CleanupAdmission;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Certifies a bounded batch of passed, uncertified stops under the engine's hooks.certify grant.
 */
final readonly class CertifyPassedStopsHandler implements CommandHandler
{
    /**
     * The most stops one pass certifies.
     */
    private const int PASS_LIMIT = 20;

    public function __construct(
        private CleanupAdmission $access,
        #[Resolver]
        private StopCheckResolver $stopCheckResolver,
    ) {}

    public function handle(CertifyPassedStopsCommand $command): void
    {
        $this->access->assertCleanupGranted(CertifyPassedStopsCommand::CLEANUP_SCOPE);

        foreach (array_values($this->stopCheckResolver->passedUncertified(self::PASS_LIMIT)->many()->resolve()->all()) as $attempt) {
            $attempt->certify();
        }
    }
}
