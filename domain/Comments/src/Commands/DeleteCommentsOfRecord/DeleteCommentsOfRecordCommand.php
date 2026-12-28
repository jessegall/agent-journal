<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteCommentsOfRecord;

use Domain\Comments\Commands\CommentCommand;

/**
 * Deletes every comment on a record.
 *
 * @extends CommentCommand<null>
 */
final readonly class DeleteCommentsOfRecordCommand extends CommentCommand
{
    public function __construct(public string $record) {}
}
