<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Support\Resolver\Attributes\Lock;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Enums\ActorAbility;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use PhpOption\Option;

#[Atomic]
final readonly class AcceptTurnPromptHandler implements CommandHandler
{
    private const int EDITOR_MESSAGE_LIMIT = 20;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

        #[Resolver]
        private ScriptEditorBindingResolver $binding,

        #[Resolver]
        private MessageResolver $message,

        #[Resolver]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, ReadMessageCommand, ShownMessage, null>
     */
    public function handle(AcceptTurnPromptCommand $command): Generator
    {
        $foundTurn = $this->session->resolve()->turnOf($command->turnId);

        if ($foundTurn->isEmpty()) {
            return null;
        }

        $turn = $foundTurn->get();

        if ($turn->prompt_accepted_at !== null) {
            return null;
        }

        $turn->acceptPrompt($command->prompt);
        $actor = $command->actor();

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
        $found = $this->binding->currentForAgent($actor->id)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $binding = $found->get();

        $reader = $this->agent->one($actor->id)->resolve();
        $messages = $this->message->unreadIn($binding->chat_id, $reader, self::EDITOR_MESSAGE_LIMIT)->many()->resolve();
        $origins = $messages->mapWithKeys(fn (Message $message) => [AttentionOrigin::message($message->id)->keyFor($actor) => $message->id]);
        $accepted = $turn->receivedOrigins([...$origins->keys()->values()]);

        foreach ($accepted as $key) {
            yield new ReadMessageCommand($origins[$key]);
        }
    }
}
