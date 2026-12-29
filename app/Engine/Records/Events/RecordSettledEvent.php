<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * A record may have come to its end, such as a question that got its answer, so what waited for it can go on.
 */
interface RecordSettledEvent extends BusMessage
{
    /**
     * The record that has nothing left to wait for; none when this change did not bring it to that.
     *
     * @return Option<RecordReference>
     */
    public function settledRecord(): Option;
}
