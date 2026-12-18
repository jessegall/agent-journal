<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

/**
 * A plan was completed: the change of its status that ended it.
 */
final readonly class PlanCompleted extends PlanUpdated {}
