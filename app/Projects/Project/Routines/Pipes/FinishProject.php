<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Pipes;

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
        $receipt = yield new ReadProjectReceipt($running);
        yield new CleanTemporaryContainer($running->container);

        return $receipt;
    }
}
