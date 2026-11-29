<?php

declare(strict_types=1);

namespace App\Problems\Commands\LinkProblemHandoffMessage;

use App\Bus\Contracts\CommandHandler;
use App\Models\Problems\Problem;

/**
 * Keeps the handoff message on its problem.
 */
final readonly class LinkProblemHandoffMessageHandler implements CommandHandler
{
    public function handle(LinkProblemHandoffMessageCommand $command): void
    {
        Problem::findLockedById($command->problemId)->linkHandoffMessage($command->messageId);
    }
}
