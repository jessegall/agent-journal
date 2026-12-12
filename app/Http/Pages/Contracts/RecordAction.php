<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\RecordActionsData;

/**
 * An action a record offers while its status allows it, such as finishing one that was started.
 */
interface RecordAction
{
    /**
     * The actions with this one added at its place, run on the record.
     */
    public function addTo(RecordActionsData $actions, string $recordId): RecordActionsData;
}
