<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

/**
 * The measure of an alert is under its limit again.
 */
final readonly class HealthAlertSolved implements HealthEvent
{
    public function __construct(public string $alertId) {}
}
