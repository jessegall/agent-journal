<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AbandonTaskWait;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskStartWaitPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Drops an agent's own wait to start a task; nothing reads it again.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskStartWaitPolicy::class, AccessType::Edit)]
final readonly class AbandonTaskWaitCommand extends TaskCommand
{
    public function __construct(public string $waitId) {}
}
