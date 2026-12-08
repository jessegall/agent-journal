<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Concerns\InteractsWithBus;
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

        $agentNumber = self::nextNumber($journal, NumberedName::Agent);
        $chatNumber = self::nextNumber($journal, NumberedName::Chat);

        $start = $command->start->numberedAgent($agentNumber);

        $title = self::titleOf($command, $chatNumber);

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
    private static function nextNumber(GlobalGroup $journal, NumberedName $name): int
    {
        $group = NumberGroup::createForJournal($journal, $name->value);

        return $group->takeNumber();
    }

    /**
     * The chat's title: the one the start names, or the numbered chat name.
     */
    private static function titleOf(StartAgentChatCommand $command, int $number): string
    {
        return $command->start->title ?? NumberedName::Chat->withNumber($number);
    }
}
