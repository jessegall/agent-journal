<?php

declare(strict_types=1);

namespace Domain\Code\Commands\ReopenCodeComment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Code\Models\CodeComment;

/**
 * Puts the mark back.
 */
#[Handles(ReopenCodeCommentCommand::class)]
final readonly class ReopenCodeCommentHandler extends CommandHandler
{
    /**
     * Puts the mark back.
     */
    public function handle(CodeComment $comment): void
    {
        $comment->reopen();
    }
}
