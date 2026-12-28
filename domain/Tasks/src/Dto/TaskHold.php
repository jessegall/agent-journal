<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Why work on a task cannot start yet, or why the task cannot be done yet, with what an agent does about it when there is something.
 */
final readonly class TaskHold
{
    /**
     * @param  string  $reason
     * @param  Option<string>  $nextStep
     */
    public function __construct(public string $reason, public Option $nextStep = new None()) {}
}
