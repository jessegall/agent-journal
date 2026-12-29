<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * What a blocked task waits for changed.
 */
final readonly class TaskWaitsChanged extends TaskUpdated {}
