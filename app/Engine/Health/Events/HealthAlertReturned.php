<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

/**
 * An alert shows again: its measure went over its limit once more, or it is no longer ignored.
 */
final readonly class HealthAlertReturned implements HealthEvent
{
    public function __construct(public string $alertId) {}
}
