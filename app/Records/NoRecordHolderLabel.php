<?php

declare(strict_types=1);

namespace App\Records;

use App\Records\Contracts\RecordHolderLabel;
use App\Support\Data\RecordIdentity;

/**
 * Names no holder: no domain that holds records is installed.
 */
final readonly class NoRecordHolderLabel implements RecordHolderLabel
{
    public function labelOf(RecordIdentity $record): string|null
    {
        return null;
    }
}
