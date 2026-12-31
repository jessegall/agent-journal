<?php

declare(strict_types=1);

namespace Domain\Code\Commands\ReplyToCodeComment;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Code\Commands\CodeCommand;
use Domain\Code\Data\CodeReplyData;
use Domain\Code\Models\CodeComment;

/**
 * Answers a comment on lines, as a reply to its message in the chat it went to.
 *
 * @extends CodeCommand<void>
 */
#[Atomic]
#[PageCommand]
#[Policy(CodeComment::class, Authorize::Use)]
final readonly class ReplyToCodeCommentCommand extends CodeCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(CodeComment::class)]
        public string $commentId,
        public CodeReplyData $data,
    ) {}
}
