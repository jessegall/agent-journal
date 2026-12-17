<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ShareNativeCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Projects\Commands\ProjectCommand;

/**
 * Gives a native child that started in its host's run a share of the checkout that run mounted.
 */
final readonly class ShareNativeCheckoutCommand extends ProjectCommand implements InternalCommand
{
    public function __construct(
        public string $runId,
        #[Target(Actor::class)]
        public string $childActorId,
        public string $occurrence,
    ) {}
}
