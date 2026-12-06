<?php

declare(strict_types=1);

namespace Domain\Tasks;

use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the task a TaskTarget command acts on, locked, from the command's taskId.
 *
 * @phpstan-require-implements TaskTarget
 */
trait ReadsTaskTarget
{
    /**
     * @return Option<Task>
     */
    public function readTaskTarget(): Option
    {
        return Some::create(TaskResolver::locking()->oneById($this->taskId)->resolve());
    }
}
