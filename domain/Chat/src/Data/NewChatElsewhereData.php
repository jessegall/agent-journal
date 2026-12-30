<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;

/**
 * The card of a new chat that works outside your own terminal.
 */
final class NewChatElsewhereData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $line,
    ) {}
}
