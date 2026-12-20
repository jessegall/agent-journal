<?php

declare(strict_types=1);

namespace Domain\Tasks\Scripting;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Scripts\Attributes\EnumWord;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TasksDomain;

/**
 * The statuses of a task, such as Journal.Tasks.Enums.Status.Open.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
#[EnumWord(TasksDomain::class, 'Status', TaskStatus::class)]
final readonly class StatusEnum {}
