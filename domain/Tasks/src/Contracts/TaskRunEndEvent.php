<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use Domain\Tasks\TaskEntity;

/**
 * A task's run ended: the task finished, was blocked or was cancelled.
 */
interface TaskRunEndEvent extends TaskEntity, TaskStateEvent {}
