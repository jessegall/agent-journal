<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\AgentTextRenderer;
use App\Actors\Enums\ActorAbility;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Support\EditorInbox;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Events\TurnWorkArrived;
use App\Sessions\Models\TurnDispatch;
use Illuminate\Contracts\Events\Dispatcher as Events;
use PhpOption\Option;

/**
 * Asks an agent to look at what is new for it: an agent whose session is idle gets a queued run whose prompt is to
 * read and answer its new messages, and one whose session was ended gets a new session for that run; a run still going
 * finds them through its hooks; an agent that never ran, or a retired one, runs none.
 */
final readonly class ActorAttention implements ActorAttentionContract
{
    public function __construct(
        private Events $events,
        private AgentTextRenderer $texts,
        private EditorInboxReader $editors,
    ) {}

    public function request(ActorReference $actor, AttentionOrigin $origin): AttentionOutcome
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return AttentionOutcome::noRuntime();
        }

        $resumable = self::resumableSession($actor->id);

        if ($resumable->isEmpty()) {
            return AttentionOutcome::noRuntime();
        }

        $session = $resumable->get();

        return $this->sendToSession($session, $origin, $actor);
    }

    private function sendToSession(AgentSession $session, AttentionOrigin $origin, ActorReference $actor): AttentionOutcome
    {
        $prompt = $this->promptFor($session, $origin);
        $key = $origin->keyFor($actor);

        // A running session's turn state keeps the work until a turn answers it; an ended one is started again.
        if ($session->isTakingTurns()) {
            $this->events->dispatch(new TurnWorkArrived($actor->id, $session->id, $key, $prompt));
        } else {
            $request = TurnRequest::forSession($session, $prompt, [$key]);
            TurnDispatch::create($request);
        }

        return AttentionOutcome::accepted($key, 0);
    }

    private function promptFor(AgentSession $session, AttentionOrigin $origin): string
    {
        if ($origin->type !== AttentionOrigin::MESSAGE) {
            return $this->texts->render('core.messages.attention');
        }

        if ($session->terminal_name !== null) {
            $message = $session->agent->getInboxMessage($origin->id);
            $text = AgentText::of('core.messages.terminal_prompt', ['body' => $message->body]);

            return $this->texts->render($text);
        }

        $editor = $this->editors->currentFor($session->agent_id);

        if ($editor === null) {
            return $this->texts->render('core.messages.attention');
        }

        $message = $session->agent->getInboxMessage($origin->id);

        if (! self::isForEditorInbox($editor, $message)) {
            return $this->texts->render('core.messages.attention');
        }

        $prompt = $this->editors->promptFor($editor, $message);

        return $this->texts->render($prompt);
    }

    /**
     * The agent's running session, or its last one when it is not retired, so a new one can start like it; an agent
     * that never ran has none.
     */
    /**
     * @return Option<AgentSession>
     */
    private static function resumableSession(string $agentId): Option
    {
        $awake = AgentResolver::option($agentId)->resolve()->filterNot(self::isRetired(...));

        return $awake->flatMap(self::liveOrLatestSessionOf(...));
    }

    private static function isRetired(Agent $agent): bool
    {
        return $agent->isRetired();
    }

    /**
     * @return Option<AgentSession>
     */
    private static function liveOrLatestSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession ?? $agent->latestSession);
    }

    private static function isForEditorInbox(EditorInbox $editor, Message $message): bool
    {
        return $editor->inboxId === $message->inbox_id;
    }
}
