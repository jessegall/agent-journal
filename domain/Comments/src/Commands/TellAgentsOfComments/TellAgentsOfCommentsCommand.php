<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\TellAgentsOfComments;

use Domain\Comments\Commands\CommentCommand;

/**
 * Notifies the agents that work on the record of the comments on it that wait for an answer and that they were not
 * notified of.
 *
 * @extends CommentCommand<null>
 */
final readonly class TellAgentsOfCommentsCommand extends CommentCommand
{
    public function __construct(public string $record) {}
}
