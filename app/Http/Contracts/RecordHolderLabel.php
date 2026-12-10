<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use App\Support\Data\RecordIdentity;

/**
 * The label of the record that holds another, such as the plan a task belongs to, filled by the domain that owns the
 * holding; none when nothing holds the record.
 *
 * @deprecated
 */
interface RecordHolderLabel
{
    /**
     * The holder's label as users read it, such as plan 3; none when nothing holds the record.
     */
    public function labelOf(RecordIdentity $record): string|null;
}
