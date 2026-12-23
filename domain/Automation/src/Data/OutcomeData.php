<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Records\RecordReference;

/**
 * What an action did: the record that proves it, written type:id.
 */
final class OutcomeData extends JournalData
{
    public function __construct(public readonly string $receipt) {}

    /**
     * The work is done, as the record shows.
     */
    public static function completed(RecordReference $receipt): self
    {
        return new self($receipt->toText());
    }
}
