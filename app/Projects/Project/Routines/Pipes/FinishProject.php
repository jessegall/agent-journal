<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Pipes;

use App\Drivers\Routines\Actions\Data\CleanTemporaryContainer;
use App\Projects\Data\Contracts\ProjectReceipt;
use App\Projects\Project\Routines\Actions\Data\ReadProjectReceipt;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use Generator;

final readonly class FinishProject
{
    /**
     * @return Generator<int, mixed, mixed, ProjectReceipt>
     */
    public function handle(RunningProjectCommand $running): Generator
    {
        $receipt = yield new ReadProjectReceipt($running);
        yield new CleanTemporaryContainer($running->container);

        return $receipt;
    }
}
