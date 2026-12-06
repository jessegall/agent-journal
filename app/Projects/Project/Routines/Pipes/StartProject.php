<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Pipes;

use App\Bus\Routines\Routine;
use App\Drivers\Routines\Actions\CheckMount;
use App\Drivers\Routines\Actions\CreateContainer;
use App\Projects\Project\Routines\Actions\BuildProjectImage;
use App\Projects\Project\Routines\Actions\StartProjectContainer;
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
        yield Routine::execute(BuildProjectImage::from(['image' => $plan->start->image]));
        $container = yield Routine::execute(CreateContainer::from(['start' => $plan->start]));
        yield Routine::execute(CheckMount::from(['container' => $container]));

        $start = StartProjectContainer::from(['command' => $plan->command, 'container' => $container]);

        return yield Routine::execute($start);
    }
}
