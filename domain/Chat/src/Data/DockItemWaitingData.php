<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;

/**
 * Whether a docked card waits for the user.
 */
final class DockItemWaitingData extends JournalData
{
    public function __construct(
        public readonly bool $isWaiting = false,
    ) {}
}
