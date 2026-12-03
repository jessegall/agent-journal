<?php

declare(strict_types=1);

namespace App\Agents\Commands\ShareClosingWords;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Generator;

final readonly class ShareClosingWordsHandler implements CommandHandler
{
    /**
     * @return Generator<int, SendMessageCommand>
     */
    public function handle(ShareClosingWordsCommand $command): Generator
    {
        $agent = Agent::findExisting($command->stack->agentId);
        $inbox = $agent->findInboxSharedWithParent();

        if ($inbox !== null) {
            yield new SendMessageCommand($inbox->id, $command->closingWords);
        }
    }
}
