<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Pipes;

use App\Accounts\Routines\Actions\Data\StartProbeContainer;
use App\Accounts\Routines\Data\ProbeStart;
use App\Accounts\Routines\Data\ProbePlan;
use App\Accounts\Routines\Data\RunningProbe;
use App\Drivers\Routines\Actions\Data\CheckMount;
use App\Drivers\Routines\Actions\Data\CreateContainer;
use App\Projects\Project\Routines\Actions\Data\BuildProjectImage;
use Generator;

final readonly class StartProbe
{
    /**
     * @return Generator<int, mixed, mixed, RunningProbe>
     */
    public function handle(ProbePlan $plan): Generator
    {
        yield new BuildProjectImage($plan->start->image);
        $container = yield new CreateContainer($plan->start);
        yield new CheckMount($container);

        $start = new ProbeStart($plan->probe, $container, $plan->folderEntryId);

        return yield new StartProbeContainer($start);
    }
}
