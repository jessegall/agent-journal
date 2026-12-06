<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Enums\ActorAbility;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnOriginReceiptResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(SessionTurn::class, [
    new IdScope(new EntryValue('command.turnId')),
])]

// ----------[ Class ]----------

#[AtomicChildren('A confirmed editor prompt acknowledges only the messages it carried.')]
final readonly class AcceptTurnPromptHandler implements CommandHandler
{
    private const int EDITOR_MESSAGE_LIMIT = 20;

    /**
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION)]
        private SessionTurnResolver $turn,

        // ----------[ Dependencies ]----------

        #[Resolver]
        private ScriptEditorBindingResolver $scriptEditorBindingResolver,
        #[Resolver]
        private MessageResolver $messageResolver,
        #[Resolver]
        private AgentResolver $agentResolver,
        #[Resolver]
        private TurnOriginReceiptResolver $turnOriginReceiptResolver,

    ) {}

    /**
     * @return Generator<int, ReadMessageCommand, ShownMessage, null>
     */
    public function handle(AcceptTurnPromptCommand $command): Generator
    {
        $foundTurn = $this->turn->resolve();

        if ($foundTurn->isEmpty()) {
            return null;
        }

        $turn = $foundTurn->get();

        if ($turn->session_id !== $command->sessionId || $turn->prompt_accepted_at !== null) {
            return null;
        }

        $turn->acceptPrompt($command->prompt);
        $actor = $command->dispatchedBy();

        if ($turn->prompt_accepted_at !== null && ActorAbility::WorksInSessions->isHeldBy($actor)) {
            yield from $this->acknowledgeEditorMessages($turn, $actor);
        }

        return null;
    }

    /**
     * @return Generator<int, ReadMessageCommand, ShownMessage, void>
     */
    private function acknowledgeEditorMessages(SessionTurn $turn, ActorReference $actor): Generator
    {
        $found = $this->scriptEditorBindingResolver->currentForAgent($actor->id)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $binding = $found->get();

        $reader = $this->agentResolver->one($actor->id)->resolve();
        $messages = $this->messageResolver->unreadIn($binding->inbox_id, $reader, self::EDITOR_MESSAGE_LIMIT)->many()->resolve();
        $origins = $messages->mapWithKeys(fn (Message $message) => [AttentionOrigin::message($message->id)->keyFor($actor) => $message->id]);
        $accepted = $this->turnOriginReceiptResolver->matchingKeys($turn, [...$origins->keys()])->resolve();

        foreach ($accepted as $key) {
            yield new ReadMessageCommand($origins[$key]);
        }
    }
}
