<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;

/**
 * Where the owner decides about a prepared change, and what the agent does while it waits.
 */
final class WaitingChangeData extends JournalData
{
    public function __construct(
        public readonly string $change,
        public readonly string $state,
        public readonly string $link,
        public readonly string $note,
    ) {}
}
