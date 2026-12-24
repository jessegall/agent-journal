<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Another minute of the journal's health was kept, so a page that shows it reads it again.
 */
final readonly class HealthMeasured implements BusMessage {}
