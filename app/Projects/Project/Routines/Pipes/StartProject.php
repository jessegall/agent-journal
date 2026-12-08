<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Pipes;

use App\Drivers\Routines\Actions\Data\CheckMount;
use App\Drivers\Routines\Actions\Data\CreateContainer;
use App\Projects\Project\Routines\Actions\Data\BuildProjectImage;
use App\Projects\Project\Routines\Actions\Data\StartProjectContainer;
use App\Projects\Project\Routines\Data\ProjectCommandPlan;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use Generator;

final readonly class StartProject
{
    /**
     * @return Generator<int, mixed, mixed, RunningProjectCommand>
     */
    public function handle(ProjectCommandPlan $plan): Generator
    {
        yield new BuildProjectImage($plan->start->image);
        $container = yield new CreateContainer($plan->start);
        yield new CheckMount($container);

        $start = new StartProjectContainer($plan->command, $container);

        return yield $start;
    }
}
