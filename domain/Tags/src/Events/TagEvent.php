<?php

declare(strict_types=1);

namespace Domain\Tags\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Tags\Models\Tag;

/**
 * Something happened to a tag.
 */
#[PlacedIn(Tag::class, 'tagId')]
interface TagEvent extends BusMessage
{
    /**
     * The id of the tag the event is about.
     */
    public string $tagId { get; }
}
