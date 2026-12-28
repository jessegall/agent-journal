<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;

/**
 * The records of one model that wait until a user answers them, such as questions. Its ForRecord names the model, and its
 * ReloadSignal the event groups after which others wait. WaitingQuerySource is the base for one that a query finds.
 */
interface WaitingRecordSource
{
    /**
     * The records that wait for an answer this viewer may give, the one that waits longest first.
     *
     * @param  WaitingViewer  $viewer
     * @param  int  $most  how many at most
     * @return list<WaitingRecord>
     */
    public function waitingFor(WaitingViewer $viewer, int $most): array;

    /**
     * The ids of those records that wait, whoever may answer them.
     *
     * @param  list<string>  $recordIds
     * @return list<string>
     */
    public function waitingAmong(array $recordIds): array;
}
