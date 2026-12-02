<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RefreshTaskWait;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Domain\Tasks\Policies\TaskStartWaitPolicy;

/**
 * Reads an agent's wait to start a task again, so its state knows whether the task can start now; any change to the
 * task or a prerequisite may ask for it.
 *
 * @extends Command<null>
 */
#[Authorize(TaskStartWaitPolicy::class, AccessType::Edit)]
final readonly class RefreshTaskWaitCommand extends Command
{
    public function __construct(public string $waitId) {}
}
