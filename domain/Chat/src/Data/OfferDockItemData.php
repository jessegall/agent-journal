<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Records\Attributes\RecordReferenceText;

/**
 * The record offered to the dock of the chat an agent works in, and whether its card waits for the user.
 */
final class OfferDockItemData extends JournalData
{
    public function __construct(
        #[RecordReferenceText]
        public readonly string $record,
        public readonly bool $isWaiting = false,
    ) {}
}
