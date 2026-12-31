<?php

declare(strict_types=1);

namespace Domain\Code\Commands\ResolveCodeComment;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Code\Commands\CodeCommand;
use Domain\Code\Models\CodeComment;

/**
 * Resolves a comment on lines, so its mark goes.
 *
 * @extends CodeCommand<void>
 */
#[PageCommand]
#[Policy(CodeComment::class, Authorize::Use)]
final readonly class ResolveCodeCommentCommand extends CodeCommand
{
    public function __construct(
        #[Target(CodeComment::class)]
        public string $commentId,
    ) {}
}
