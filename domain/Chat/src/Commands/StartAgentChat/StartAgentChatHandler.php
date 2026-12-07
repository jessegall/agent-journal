<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Child;
use App\Records\Models\NumberGroup;
use App\Support\Data\RecordIdentity;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\NumberedName;
use Generator;

/**
 * Starts the agent, then opens the chat between the starter and it, in one transaction.
 */
final readonly class StartAgentChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, StartAgentCommand|StartChatCommand, mixed, RecordIdentity>
     */
    public function handle(StartAgentChatCommand $command): Generator
    {
        $agentNumber = NumberGroup::createForJournal(NumberedName::Agent->value)->takeNumber();
        $chatNumber = NumberGroup::createForJournal(NumberedName::Chat->value)->takeNumber();
        $start = $command->start->numberedAgent($agentNumber);
        $title = $command->start->title ?? NumberedName::Chat->withNumber($chatNumber);

        $agentId = yield from Child::result(new StartAgentCommand($start));

        $members = [
            $command->actor(),
            ActorReference::forAgent($agentId),
        ];

        return yield from Child::result(new StartChatCommand($members, $title));
    }
}
