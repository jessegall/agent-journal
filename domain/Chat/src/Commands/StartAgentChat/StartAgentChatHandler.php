<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Records\Models\GlobalGroup;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Resolvers\Records\GlobalGroupResolver;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\NumberedName;
use Generator;

/**
 * Starts the agent, then opens the chat between the starter and it, in one transaction.
 *
 * @deprecated
 */
final readonly class StartAgentChatHandler extends ChatCommandHandler
{
    use InteractsWithBus;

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

        $chatNumber = $this->nextNumber($journal, NumberedName::Chat);

        $start = $command->start->agentStart();

        $title = $this->titleOf($command, $chatNumber);

        $agent = yield from $this->childResult(new StartAgentCommand($start));

        $members = [
            $command->actor(),
            ActorReference::forAgent($agent->id),
        ];

        return yield from $this->childResult(new StartChatCommand($members, $title));
    }

    /**
     * Takes the next number of the journal's group for this kind of name.
     */
    private function nextNumber(GlobalGroup $journal, NumberedName $name): int
    {
        $group = NumberGroup::createForJournal($journal, $name->value);

        return $group->takeNumber();
    }

    /**
     * The chat's title: the one the start names, or the numbered chat name.
     */
    private function titleOf(StartAgentChatCommand $command, int $number): string
    {
        return $command->start->title ?? NumberedName::Chat->withNumber($number);
    }
}
