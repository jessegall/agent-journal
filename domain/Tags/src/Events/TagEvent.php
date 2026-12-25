<?php

declare(strict_types=1);

namespace Domain\Tags\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a tag.
 */
interface TagEvent extends BusMessage
{
    /**
     * The id of the tag the event is about.
     */
    public string $tagId { get; }
}
