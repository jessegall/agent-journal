<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Child;
use App\Records\Models\GlobalGroup;
use App\Records\Models\NumberGroup;
use App\Resolvers\Records\GlobalGroupResolver;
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
     * @param  GlobalGroupResolver<GlobalGroup>  $group
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private GlobalGroupResolver $group,

    ) {}

    /**
     * @return Generator<int, StartAgentCommand|StartChatCommand, mixed, RecordIdentity>
     */
    public function handle(StartAgentChatCommand $command): Generator
    {
        $journal = $this->group->journal()->resolve();
        $agents = NumberGroup::createForJournal($journal, NumberedName::Agent->value);
        $chats = NumberGroup::createForJournal($journal, NumberedName::Chat->value);
        $agentNumber = $agents->takeNumber();
        $chatNumber = $chats->takeNumber();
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
