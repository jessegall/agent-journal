<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Comments\Models\Comment;

/**
 * Something happened to a comment.
 */
#[PlacedIn(property: 'record')]
#[PlacedIn(property: 'previousRecord')]
#[PlacedIn(Comment::class, 'commentId')]
#[PlacedIn(Comment::class, 'parentCommentId')]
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

    /**
     * The record the comment is on, as a reference.
     */
    public string $record { get; }
}
