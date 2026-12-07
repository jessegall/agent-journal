<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Enums\ActorAbility;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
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

        // ----------[ Dependencies ]----------

        private EditorInboxReader $editors,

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

        if ($this->hasAcceptedAsSessionActor($turn, $actor)) {
            foreach ($this->acceptedEditorMessageIds($turn, $actor) as $messageId) {
                yield new ReadMessageCommand($messageId);
            }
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
    private function acceptedEditorMessageIds(SessionTurn $turn, ActorReference $actor): array
    {
        $editor = $this->editors->currentFor($actor->id);

        if ($editor === null) {
            return [];
        }

        $reader = AgentResolver::one($actor->id)->resolve();
        $inbox = InboxResolver::one($editor->inboxId)->resolve();
        $messages = $inbox->unreadMessagesOf($reader, self::EDITOR_MESSAGE_LIMIT);
        $origins = $messages->mapWithKeys(fn (Message $message) => [AttentionOrigin::message($message->id)->keyFor($actor) => $message->id]);
        $accepted = $turn->receivedOrigins([...$origins->keys()->values()]);

        return array_map(static fn (string $key) => $origins[$key], $accepted);
    }

    private function hasAcceptedAsSessionActor(
        \App\Sessions\Models\SessionTurn $turn,
        \App\Actors\ActorReference $actor,
    ): bool
    {
        return $turn->prompt_accepted_at !== null && ActorAbility::WorksInSessions->isHeldBy($actor);
    }
}
