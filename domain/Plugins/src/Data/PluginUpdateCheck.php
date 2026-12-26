<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\Plugins\Enums\PluginUpdateStatus;

/**
 * The stored state of a plugin's latest update check.
 */
final class PluginUpdateCheck extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly PluginUpdateStatus $status,
        public readonly CarbonImmutable $at,
    ) {}

    /**
     * The check status at the given time, with running checks refused after an hour.
     */
    public function statusAt(CarbonImmutable $time): PluginUpdateStatus
    {
        $deadline = $time->subHour();

        if ($this->status->is(PluginUpdateStatus::Checking) && $this->at->isBefore($deadline)) {
            return PluginUpdateStatus::Refused;
        }

        return $this->status;
    }
}
