<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

/**
 * A user keeps an alert quiet for a while.
 */
final readonly class HealthAlertIgnored implements HealthEvent
{
    public function __construct(public string $alertId) {}
}
