<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchSubagent;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Data\DispatchedAgentData;
use App\Agents\Exceptions\StartRefused;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Generator;

final readonly class DispatchSubagentHandler implements CommandHandler
{
    public function __construct(private CurrentActor $actors) {}

    /**
     * @return Generator<int, StartAgentCommand|OpenInboxCommand|SendMessageCommand, mixed, DispatchedAgentData>
     *
     * @throws StartRefused
     */
    public function handle(DispatchSubagentCommand $command): Generator
    {
        $parent = $command->actor();

        if (! $this->actors->startProfileAuthority()->isDefined()) {
            throw StartRefused::agentCallerRequired();
        }

        $dispatch = $command->dispatch;

        $childId = yield from Child::result(new StartAgentCommand($dispatch->start()));

        $child = ActorReference::forAgent($childId);

        $inbox = yield from Child::result(new OpenInboxCommand([$parent, $child]));

        $inboxId = $inbox->id;

        $messageId = yield from Child::result(new SendMessageCommand($inboxId, $dispatch->brief));

        return new DispatchedAgentData($childId, $inboxId, $messageId);
    }
}
