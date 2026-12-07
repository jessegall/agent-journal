<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Pipes;

use App\Accounts\Routines\Actions\Data\CleanProbeFolder;
use App\Accounts\Routines\Actions\Data\ReadProbeOwner;
use App\Accounts\Routines\Actions\Data\SaveAgentUser;
use App\Accounts\Routines\Data\RunningProbe;
use App\Bus\Routines\Routine;
use App\Drivers\Routines\Actions\Data\CleanTemporaryContainer;
use Generator;

final readonly class FinishProbe
{
    /**
     * @return Generator<int, mixed, mixed, int>
     */
    public function handle(RunningProbe $running): Generator
    {
        $owner = yield Routine::execute(ReadProbeOwner::from(['running' => $running]));
        yield Routine::execute(CleanTemporaryContainer::from(['container' => $running->container]));

        $cleanup = CleanProbeFolder::from(['probe' => $running->probe, 'folderEntryId' => $running->folderEntryId]);

        yield Routine::execute($cleanup);

        return yield Routine::execute(SaveAgentUser::from(['ownerId' => $owner]));
    }
}
