<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

/**
 * A measure of the journal stayed over its limit, so its alert shows.
 */
final readonly class HealthAlertShown implements HealthEvent
{
    public function __construct(public string $alertId) {}
}
