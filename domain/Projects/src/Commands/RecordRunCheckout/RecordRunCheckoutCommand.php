<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordRunCheckout;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Resources\ProjectRunCheckoutResource;

/**
 * Records the ready checkout a run started in the project folder mounted.
 *
 * @extends ProjectCommand<Option<ProjectRunCheckoutResource>>
 */
final readonly class RecordRunCheckoutCommand extends ProjectCommand implements InternalCommand
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
    ) {}
}
