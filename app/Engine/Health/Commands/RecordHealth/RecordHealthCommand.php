<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\RecordHealth;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Health\Dto\HealthReading;

/**
 * Keeps how the measures of the journal's health stand now, and opens, shows or ends their alerts.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class RecordHealthCommand extends Command
{
    /**
     * @param  list<HealthReading>  $readings
     */
    public function __construct(public array $readings) {}
}
