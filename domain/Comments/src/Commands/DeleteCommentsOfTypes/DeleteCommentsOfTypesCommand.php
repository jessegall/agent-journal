<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteCommentsOfTypes;

use Domain\Comments\Commands\CommentCommand;

/**
 * Deletes every comment on the records of these types.
 *
 * @extends CommentCommand<null>
 */
final readonly class DeleteCommentsOfTypesCommand extends CommentCommand
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(public array $types) {}
}
