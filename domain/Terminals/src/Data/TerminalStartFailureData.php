<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * Why the agent of a closed terminal was not started or could not go on.
 */
final class TerminalStartFailureData extends JournalData
{
    public function __construct(public readonly string $reason) {}
}
