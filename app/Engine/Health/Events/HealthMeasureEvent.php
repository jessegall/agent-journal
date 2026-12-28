<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A measure of the journal's health has newer values.
 */
interface HealthMeasureEvent extends BusMessage {}
