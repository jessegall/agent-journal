<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\MoveMetricsOfProject;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Metrics\Commands\MetricCommand;

/**
 * Takes the metrics out of a project that is about to be deleted or was joined to another; one whose name is taken
 * where they go stays.
 *
 * @extends MetricCommand<null>
 */
#[InternalCommand]
final readonly class MoveMetricsOfProjectCommand extends MetricCommand
{
    /**
     * @param  string  $projectId
     * @param  Option<string>  $destinationId  the project they go to; none for metrics that stay without one
     */
    public function __construct(public string $projectId, public Option $destinationId = new None()) {}
}
