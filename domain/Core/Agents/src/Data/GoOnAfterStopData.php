<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;

/**
 * Which processes still run as an agent goes on after a stop.
 */
final class GoOnAfterStopData extends JournalData
{
    /**
     * @param  list<string>  $runningProcessIds
     */
    public function __construct(public readonly array $runningProcessIds) {}
}
