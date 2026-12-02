<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AbandonTaskWait;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Domain\Tasks\Policies\TaskStartWaitPolicy;

/**
 * Drops an agent's own wait to start a task; nothing reads it again.
 *
 * @extends Command<null>
 */
#[Authorize(TaskStartWaitPolicy::class, AccessType::Edit)]
final readonly class AbandonTaskWaitCommand extends Command
{
    public function __construct(public string $waitId) {}
}
