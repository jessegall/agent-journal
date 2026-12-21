<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * An event whose record shows in the conversation it happened in, such as the answer to a comment.
 */
interface MomentEvent extends BusMessage
{
    /**
     * The record that shows; none when this one does not.
     *
     * @return Option<RecordReference>
     */
    public function shownRecord(): Option;
}
