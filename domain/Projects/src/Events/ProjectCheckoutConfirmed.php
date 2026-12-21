<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;

/**
 * A checkout of the project is prepared and ready to work in.
 */
final readonly class ProjectCheckoutConfirmed implements ProjectEvent, StartPreparationEvent
{
    public function __construct(public string $projectId, public int $number, public string $checkoutId) {}
}
