<?php

declare(strict_types=1);

namespace Domain\Comments\Contracts;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;

/**
 * Says who works on a record of its domain, besides the one it belongs to; they hear of what is said about it.
 */
interface RecordWorkers
{
    /**
     * The ids of the actors that work on the record, the one it belongs to first; none for a record of another domain.
     *
     * @param  RootModel  $record
     * @return Option<list<string>>
     */
    public function workerIdsOf(RootModel $record): Option;
}
