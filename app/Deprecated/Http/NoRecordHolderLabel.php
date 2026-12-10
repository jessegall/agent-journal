<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Contracts\RecordHolderLabel;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Names no holder: no domain that holds records is installed.
 *
 * @deprecated
 */
final readonly class NoRecordHolderLabel implements RecordHolderLabel
{
    public function labelOf(RecordIdentity $record): string|null
    {
        return null;
    }
}
