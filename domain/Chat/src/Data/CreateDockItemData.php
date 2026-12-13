<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Records\Attributes\RecordReferenceText;
use Domain\Chat\Attributes\DockableRecord;

/**
 * The record to dock in a chat, and whether its card waits for the user.
 */
final class CreateDockItemData extends JournalData
{
    public function __construct(
        #[RecordReferenceText, DockableRecord]
        public readonly string $record,
        public readonly bool $isWaiting = false,
    ) {}
}
