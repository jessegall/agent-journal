<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchSubagent;

use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Exceptions\StartRefused;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Generator;

final readonly class DispatchSubagentHandler implements CommandHandler
{
    /**
     * @return Generator<int, StartAgentCommand|OpenInboxCommand|SendMessageCommand, mixed, DispatchedAgentData>
     *
     * @throws StartRefused
     */
    public function handle(DispatchSubagentCommand $command): Generator
    {
        $parent = $command->dispatchedBy();

        if (! $parent->isAgent()) {
            throw StartRefused::agentCallerRequired();
        }

        $dispatch = $command->dispatch;
        $childId = yield new StartAgentCommand($dispatch->start());
        $child = ActorReference::forAgent($childId);
        $inboxId = yield new OpenInboxCommand([$parent, $child]);
        $messageId = yield new SendMessageCommand($inboxId, $dispatch->brief);

        return new DispatchedAgentData($childId, $inboxId, $messageId);
    }
}
