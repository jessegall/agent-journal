<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Pipes;

use App\Accounts\Routines\Actions\StartProbeContainer;
use App\Accounts\Routines\Data\ProbePlan;
use App\Accounts\Routines\Data\RunningProbe;
use App\Bus\Routines\Routine;
use App\Drivers\Routines\Actions\CheckMount;
use App\Drivers\Routines\Actions\CreateContainer;
use App\Projects\Project\Routines\Actions\BuildProjectImage;
use Generator;

final readonly class StartProbe
{
    /**
     * @return Generator<int, mixed, mixed, RunningProbe>
     */
    public function handle(ProbePlan $plan): Generator
    {
        yield Routine::execute(BuildProjectImage::from(['image' => $plan->start->image]));

        $container = yield Routine::execute(CreateContainer::from(['start' => $plan->start]));

        yield Routine::execute(CheckMount::from(['container' => $container]));

        $request = StartProbeContainer::from([
            'start' => ['probe' => $plan->probe, 'container' => $container, 'folderEntryId' => $plan->folderEntryId],
        ]);

        return yield Routine::execute($request);
    }
}
