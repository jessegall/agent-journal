<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\DispatchMode;

/**
 * How a subagent works: in its parent's folder, only reading, or in a copy of its own.
 */
final class CreateSubagentCheckoutData extends JournalData
{
    public function __construct(
        public readonly DispatchMode $mode,
    ) {}
}
