<?php

declare(strict_types=1);

namespace App\Problems\Commands\LinkProblemHandoffMessage;

use App\Bus\Contracts\CommandHandler;
use App\Problems\Models\Problem;

/**
 * Keeps the handoff message on its problem.
 */
final readonly class LinkProblemHandoffMessageHandler implements CommandHandler
{
    public function handle(LinkProblemHandoffMessageCommand $command): void
    {
        $problem = Problem::findLockedById($command->problemId);
        $problem->linkHandoffMessage($command->messageId);
    }
}
