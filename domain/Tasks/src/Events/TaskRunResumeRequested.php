<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use Domain\Tasks\Contracts\TaskRunEvent;

/**
 * @deprecated
 */
final readonly class TaskRunResumeRequested extends TaskStackRequested implements TaskRunEvent {}
