<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Options\Option;

/**
 * Supplies work to store beside an event in the same transaction, without reading its records.
 */
interface EventJobSource
{
    /**
     * The job to send independently of the event, if this source handles it.
     *
     * @param  BusMessage  $event
     * @return Option<RecoverableJob>
     */
    public function jobFor(BusMessage $event): Option;
}
