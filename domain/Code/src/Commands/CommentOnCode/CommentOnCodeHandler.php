<?php

declare(strict_types=1);

namespace Domain\Code\Commands\CommentOnCode;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Code\Models\CodeComment;
use Domain\Code\Support\CodeMessageText;
use Domain\Code\Support\SharedChatReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Projects\Contracts\ProjectContract;

/**
 * Writes the message the comment goes out with, and keeps where it stands.
 */
#[Handles(CommentOnCodeCommand::class)]
final readonly class CommentOnCodeHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private SharedChatReader $shared) {}

    /**
     * Writes the lines with what was written about them under them, and keeps where they stand.
     */
    public function handle(CommentOnCodeCommand $command, ProjectContract $project, Actor $actor): void
    {
        $this->shared->refuseShared($command->inboxId);

        $body = CodeMessageText::of($command->data->block, $command->data->text);
        $message = $this->inboxes->send($command->inboxId, $body);

        CodeComment::create($project, $message, $actor, $command->data);
    }
}
