<?php

declare(strict_types=1);

namespace Domain\Rules\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentTarget;
use Domain\Rules\Models\Rule;
use Override;

/**
 * Offers Comment in the menu of a rule.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class RuleCommentTarget extends CommentTarget
{
    #[Override]
    public static function recordClass(): string
    {
        return Rule::class;
    }
}
