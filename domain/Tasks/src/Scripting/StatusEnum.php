<?php

declare(strict_types=1);

namespace Domain\Tasks\Scripting;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Scripts\Contracts\ScriptEnum;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * The statuses of a task, such as Journal.Tasks.Enums.Status.Open.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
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
    public static function domain(): string
    {
        return TasksDomain::class;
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
