<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentTarget;
use Domain\Projects\Models\Project;
use Override;

/**
 * Offers Comment in the menu of a project.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class ProjectCommentTarget extends CommentTarget
{
    #[Override]
    public static function recordClass(): string
    {
        return Project::class;
    }
}
