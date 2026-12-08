<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Pipes;

use App\Accounts\Routines\Actions\Data\CleanProbeFolder;
use App\Accounts\Routines\Actions\Data\ReadProbeOwner;
use App\Accounts\Routines\Actions\Data\SaveAgentUser;
use App\Accounts\Routines\Data\RunningProbe;
use App\Drivers\Routines\Actions\Data\CleanTemporaryContainer;
use Generator;

final readonly class FinishProbe
{
    /**
     * @return Generator<int, mixed, mixed, int>
     */
    public function handle(RunningProbe $running): Generator
    {
        $owner = yield new ReadProbeOwner($running);
        yield new CleanTemporaryContainer($running->container);

        $cleanup = new CleanProbeFolder($running->probe, $running->folderEntryId);

        yield $cleanup;

        return yield new SaveAgentUser($owner);
    }
}
