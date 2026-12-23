<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * An action whose receipts are records a user can open.
 */
interface LinksReceipts
{
    /**
     * The address of what a run did, for an automation that stands in the place; none for a record of another action.
     *
     * @param  RecordReference  $receipt
     * @param  RecordReference  $place
     * @return Option<string>
     */
    public function receiptAddress(RecordReference $receipt, RecordReference $place): Option;
}
