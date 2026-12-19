<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentTarget;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Offers Comment in the menu of a task.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class TaskCommentTarget extends CommentTarget
{
    #[Override]
    public static function recordClass(): string
    {
        return Task::class;
    }

    #[Override]
    public static function isLeading(): bool
    {
        return true;
    }
}
