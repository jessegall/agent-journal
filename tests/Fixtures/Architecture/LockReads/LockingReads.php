<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\LockReads;

use Domain\Tasks\Models\Task;

final class LockingReads
{
    public function lockedTask(string $id): Task
    {
        return Task::locked()->findOrFail($id);
    }

    public function taskLockedPastTheBuilder(string $id): Task
    {
        return Task::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }
}
