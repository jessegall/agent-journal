<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * Something changed in a task itself, so also in a list it stands in. What is written in its log changes no list.
 */
interface TaskRecordEvent extends TaskEvent {}
