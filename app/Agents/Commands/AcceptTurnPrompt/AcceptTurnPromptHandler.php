<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Models\Message;
use App\Messages\ShownMessage;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Exceptions\TurnPromptRefused;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\None;
use PhpOption\Option;

#[Atomic]
final readonly class AcceptTurnPromptHandler implements CommandHandler
{
    /**
     * The most unread messages looked through for those the accepted prompt carried.
     */
    private const int MESSAGE_LIMIT = 20;

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('agent')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * Everything is checked before anything changes: a repeat of the accepted words answers nothing, a repeat with
     * other words is refused, and words that are not the turn's own leave it waiting.
     *
     * @return Generator<int, ReadMessageCommand, ShownMessage, void>
     */
    public function handle(AcceptTurnPromptCommand $command): Generator
    {
        $session = $this->session->resolve();

        $acceptable = $this->acceptableTurn($session, $command);

        if ($acceptable->isEmpty()) {
            return;
        }

        $turn = $acceptable->get();
        $carried = $this->accept($turn, $session, $command->prompt);

        foreach ($carried as $message) {
            yield new ReadMessageCommand($message->inbox_id, $message->id);
        }
    }

    /**
     * The turn the command names, when these are its own words handed in for the first time.
     *
     * @return Option<SessionTurn>
     *
     * @throws TurnPromptRefused
     */
    private function acceptableTurn(AgentSession $session, AcceptTurnPromptCommand $command): Option
    {
        $found = $session->turnOf($command->turnId);

        if ($found->isEmpty()) {
            return $found;
        }

        if (! $this->isFirstHandIn($found->get(), $command->prompt)) {
            return None::create();
        }

        return $found;
    }

    /**
     * Accepts the turn's prompt and records on its receipts the messages it carried, which it gives back.
     *
     * @return list<Message>
     */
    private function accept(SessionTurn $turn, AgentSession $session, string $prompt): array
    {
        $turn->acceptPrompt($prompt);
        $carried = $this->acceptedMessages($turn, $session);

        foreach ($carried as $key => $message) {
            $turn->receiptOfOrigin($key)->get()->recordMessage($message);
        }

        return array_values($carried);
    }

    /**
     * Whether these are the turn's own words, handed in for the first time; a repeat of other words is refused.
     *
     * @throws TurnPromptRefused
     */
    private function isFirstHandIn(SessionTurn $turn, string $prompt): bool
    {
        $isTurnPrompt = $turn->isPromptOf($prompt);

        if (! $turn->hasAcceptedPrompt()) {
            return $isTurnPrompt;
        }

        if (! $isTurnPrompt) {
            throw TurnPromptRefused::changedOnRepeat($turn->id);
        }

        return false;
    }

    /**
     * The session agent's unread messages whose whole text the accepted prompt carried, by their origin key, so they
     * count as read and the turn knows which messages it answers.
     *
     * @return array<string, Message>
     */
    private function acceptedMessages(SessionTurn $turn, AgentSession $session): array
    {
        $reader = $session->agent;
        $actor = ActorReference::of($reader);
        $messages = $reader->unreadMessages(self::MESSAGE_LIMIT);
        $origins = $messages->mapWithKeys(fn (Message $message) => [AttentionOrigin::message($message->id)->keyFor($actor) => $message]);
        $accepted = $turn->receivedOrigins([...$origins->keys()->values()]);

        return $origins->toBase()->only($accepted)->all();
    }
}
