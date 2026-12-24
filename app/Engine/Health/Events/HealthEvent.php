<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to an alert on the journal's health.
 */
interface HealthEvent extends BusMessage {}
