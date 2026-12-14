<?php

declare(strict_types=1);

namespace Domain\Tasks\Scripting;

use App\Engine\Scripting\Contracts\ScriptEnum;
use Domain\Tasks\Enums\TaskStatus;
use Override;

/**
 * The statuses of a task, such as Journal.Tasks.Enums.Status.Open.
 */
final readonly class StatusEnum implements ScriptEnum
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Status';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function enum(): string
    {
        return TaskStatus::class;
    }
}
