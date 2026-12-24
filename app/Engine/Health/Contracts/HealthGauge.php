<?php

declare(strict_types=1);

namespace App\Engine\Health\Contracts;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Options\Option;

/**
 * Reads one measure of the journal's health. Each is read every ten seconds, so it reads what is there already, never
 * waits and never makes work of its own.
 */
interface HealthGauge
{
    /**
     * How the measure stands now; none where that cannot be known.
     *
     * @return Option<HealthReading>
     */
    public function read(): Option;
}
