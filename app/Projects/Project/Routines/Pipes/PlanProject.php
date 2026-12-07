<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Pipes;

use App\Bus\Routines\Routine;
use App\Projects\Project\Routines\Actions\Data\PlanProjectCommand;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use App\Projects\Project\Routines\Data\ProjectCommandPlan;
use Generator;

final readonly class PlanProject
{
    /**
     * @return Generator<int, mixed, mixed, ProjectCommandPlan>
     */
    public function handle(ProjectCommandInput $command): Generator
    {
        return yield Routine::execute(PlanProjectCommand::from(['command' => $command]));
    }
}
