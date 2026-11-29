<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;

/**
 * A Connect attempt reserved consent at its application's client, after the reservation was saved.
 */
final readonly class ConsentReservationMade implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $reservationId, public string $attemptId) {}
}
