<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a comment.
 */
interface CommentEvent extends BusMessage
{
    /**
     * The id of the comment the event is about.
     */
    public string $commentId { get; }

    /**
     * The number the record goes by.
     */
    public int $number { get; }
}
