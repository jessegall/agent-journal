<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ShareNativeCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Resources\ProjectCheckoutResource;

/**
 * Gives a native child that started in its host's run a share of the checkout that run mounted.
 *
 * @extends ProjectCommand<Option<ProjectCheckoutResource>>
 */
final readonly class ShareNativeCheckoutCommand extends ProjectCommand implements InternalCommand
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        #[Target(Actor::class)]
        public string $childActorId,
        public string $occurrence,
    ) {}
}
