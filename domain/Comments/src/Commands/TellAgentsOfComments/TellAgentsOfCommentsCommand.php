<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\TellAgentsOfComments;

use Domain\Comments\Commands\CommentCommand;

/**
 * Tells the agents that work on the record of the comments on it that wait for an answer and that they do not know of.
 *
 * @extends CommentCommand<null>
 */
final readonly class TellAgentsOfCommentsCommand extends CommentCommand
{
    public function __construct(public string $record) {}
}
