<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Terminals\Dto\DriverLine;
use Domain\Terminals\Dto\WaiterAbilities;
use Domain\Terminals\Dto\WaiterReply;

/**
 * Adds to the answer of a waiter what its driver has to get now: an interrupt, a chosen setting or the line that starts
 * a turn.
 */
final readonly class DriverLineTaker
{
    public function __construct(
        private TurnInterrupts $interrupts,
        private SettingsLineWriter $settingsLines,
        private WakeLineTaker $wakeLines,
    ) {}

    /**
     * The answer with what comes first of the three, as far as the waiter takes it. A chosen setting reaches the driver
     * also while it works on a turn.
     */
    public function addTo(
        WaiterReply $reply,
        DriverRunContract $run,
        WaiterAbilities $waiter,
        bool $isWorking,
    ): WaiterReply {
        if ($waiter->takesInterrupts && $this->interrupts->takeFor($run)) {
            return $reply->withInterrupt();
        }

        if (! $waiter->hasRoomForLine()) {
            return $reply;
        }

        // The effort follows the model, so the waiter comes back soon.
        foreach ($this->settingLinesFor($run, $waiter) as $line) {
            return $reply->withLine($line)->pollSoon();
        }

        if ($isWorking) {
            return $reply;
        }

        return $this->wakeLines->takeFor($run)->map($reply->withLine(...))->getOrElse($reply);
    }

    /**
     * The line that sets what a user chose in the journal; none without one, or for a waiter that types none.
     *
     * @param  DriverRunContract  $run
     * @param  WaiterAbilities  $waiter
     * @return list<DriverLine>
     */
    private function settingLinesFor(DriverRunContract $run, WaiterAbilities $waiter): array
    {
        if (! $waiter->typesSettings) {
            return [];
        }

        $lines = [];

        foreach ($this->settingsLines->takeFor($run->id) as $text) {
            $lines[] = DriverLine::ofSetting($text);
        }

        return $lines;
    }
}
