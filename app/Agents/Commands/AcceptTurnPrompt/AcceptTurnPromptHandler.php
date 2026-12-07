<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Enums\ActorAbility;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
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

    ) {}

    /**
     * @return Generator<int, ReadMessageCommand, ShownMessage, void>
     */
    public function handle(AcceptTurnPromptCommand $command): Generator
    {
        $pending = $this->pendingTurn($command);

        if ($pending->isEmpty()) {
            return;
        }

        $turn = $pending->get();
        $turn->acceptPrompt($command->prompt);
        $actor = $command->actor();

        foreach ($this->editorMessageIdsToRead($turn, $actor) as $messageId) {
            yield new ReadMessageCommand($messageId);
        }
    }

    /** @return Option<SessionTurn> */
    private function pendingTurn(AcceptTurnPromptCommand $command): Option
    {
        $session = $this->session->resolve();
        $foundTurn = $session->turnOf($command->turnId);

        return $foundTurn->filter(static fn (SessionTurn $turn) => $turn->prompt_accepted_at === null);
    }

    /**
     * @return list<string>
     */
    private function editorMessageIdsToRead(SessionTurn $turn, ActorReference $actor): array
    {
        if ($turn->prompt_accepted_at === null || ! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return [];
        }

        $found = $this->binding->currentForAgent($actor->id)->optional()->resolve();

        if ($found->isEmpty()) {
            return [];
        }

        $binding = $found->get();

        $reader = AgentResolver::one($actor->id)->resolve();
        $messages = $this->message->unreadIn($binding->chat_id, $reader, self::EDITOR_MESSAGE_LIMIT)->many()->resolve();
        $origins = $messages->mapWithKeys(fn (Message $message) => [AttentionOrigin::message($message->id)->keyFor($actor) => $message->id]);
        $accepted = $turn->receivedOrigins([...$origins->keys()->values()]);

        return array_map(static fn (string $key) => $origins[$key], $accepted);
    }
}
