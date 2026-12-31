<?php

declare(strict_types=1);

namespace Domain\Code\Commands\ResolveCodeComment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Code\Models\CodeComment;

/**
 * Takes the mark off.
 */
#[Handles(ResolveCodeCommentCommand::class)]
final readonly class ResolveCodeCommentHandler extends CommandHandler
{
    /**
     * Takes the mark off.
     */
    public function handle(CodeComment $comment): void
    {
        $comment->resolve();
    }
}
