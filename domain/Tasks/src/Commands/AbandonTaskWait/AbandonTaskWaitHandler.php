<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AbandonTaskWait;

use App\Projects\Exceptions\ModelMissing;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Models\TaskStartWait;

final readonly class AbandonTaskWaitHandler extends TaskCommandHandler
{
    /**
     * Ends the caller's own wait; dropping it again keeps the first reason it ended for.
     *
     * @throws ModelMissing
     */
    public function handle(AbandonTaskWaitCommand $command): void
    {
        TaskStartWait::ownedForUpdate($command->waitId)->endWith(TaskStartWaitEnd::Abandoned);
    }
}
