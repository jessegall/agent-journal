<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Pipes;

use App\Bus\Routines\Routine;
use App\Drivers\Routines\Actions\Data\CleanTemporaryContainer;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Project\Routines\Actions\Data\ReadProjectReceipt;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use Generator;

final readonly class FinishProject
{
    /**
     * @return Generator<int, mixed, mixed, GitObservationReceiptData|ProjectCloneReceiptData>
     */
    public function handle(RunningProjectCommand $running): Generator
    {
        $receipt = yield Routine::execute(ReadProjectReceipt::from(['running' => $running]));
        yield Routine::execute(CleanTemporaryContainer::from(['container' => $running->container]));

        return $receipt;
    }
}
