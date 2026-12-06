<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartAgentChat;

use App\Actors\ActorReference;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Child;
use App\Records\Models\NumberGroup;
use App\Resolvers\Records\NumberGroupResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\NameScope;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\NumberedName;
use Generator;

// ----------[ Resolver Scopes ]----------

#[Scoped(NumberGroup::class, [
    new NameScope(NumberedName::Agent->value),
])]

// ----------[ Class ]----------

/**
 * Starts the agent, then opens the chat between the starter and it, in one transaction.
 */
final readonly class StartAgentChatHandler extends ChatCommandHandler
{
    /**
     * @param  NumberGroupResolver<NumberGroup>  $agentNames
     * @param  NumberGroupResolver<NumberGroup>  $chatNames
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private NumberGroupResolver $agentNames,

        #[ResolvesAs(ModelResolver::ONE), Locked, Scoped([new NameScope(NumberedName::Chat->value)])]
        private NumberGroupResolver $chatNames,

    ) {}

    /**
     * @return Generator<int, StartAgentCommand|StartChatCommand, string, string>
     */
    public function handle(StartAgentChatCommand $command): Generator
    {
        $agentNumber = $this->agentNames->resolve()->takeNumber();
        $chatNumber = $this->chatNames->resolve()->takeNumber();
        $start = $command->start->numberedAgent($agentNumber);
        $title = $command->start->title ?? NumberedName::Chat->withNumber($chatNumber);
        $agentId = (yield from Child::run(new StartAgentCommand($start)))->get();

        $members = [
            $command->dispatchedBy(),
            ActorReference::forAgent($agentId),
        ];

        return (yield from Child::run(new StartChatCommand($members, $title)))->get();
    }
}
