<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingSelection;

/**
 * The records of one model that wait until a user answers them, such as questions. Its ForRecord names the model, and its
 * ReloadSignal the event groups after which others wait. WaitingQuerySource is the base for one that a query finds.
 */
interface WaitingRecordSource
{
    /**
     * The waiting records of the selection that its viewer may answer, the one that waits longest first. Askers and limit
     * apply in the query, and records without an asker never fit named askers.
     *
     * @param  WaitingSelection  $selection
     * @return list<WaitingRecord>
     */
    public function waitingFor(WaitingSelection $selection): array;

    /**
     * The ids of those records that wait, whoever may answer them.
     *
     * @param  list<string>  $recordIds
     * @return list<string>
     */
    public function waitingAmong(array $recordIds): array;
}
