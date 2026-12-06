<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorAttention as ActorAttentionContract;
use App\Actors\Contracts\AgentTextRenderer;
use App\Actors\Enums\ActorAbility;
use App\Agents\Data\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Profiles\Data\ProfileBase;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Events\TurnWorkArrived;
use App\Sessions\Models\TurnDispatch;
use Illuminate\Contracts\Events\Dispatcher as Events;
use PhpOption\None;
use PhpOption\Option;

/**
 * Asks an agent to look at what is new for it: an agent whose session is idle gets a queued run whose prompt is to
 * read and answer its new messages, and one whose session was ended gets a new session for that run; a run still going
 * finds them through its hooks; an agent that never ran, or a retired one, runs none.
 */
final readonly class ActorAttention implements ActorAttentionContract
{
    public function __construct(private Events $events, private AgentTextRenderer $texts) {}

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

        $prompt = $this->promptFor($session, $origin);
        $key = $origin->keyFor($actor);

        // A running session's turn state keeps the work until a turn answers it; an ended one is started again.
        if ($session->isTakingTurns()) {
            $this->events->dispatch(new TurnWorkArrived($actor->id, $session->id, $key, $prompt));
        } else {
            $request = TurnRequest::forSession($session, $prompt, [$key]);
            TurnDispatch::create($request);
        }

        return AttentionOutcome::accepted($origin->keyFor($actor), 0);
    }

    private function promptFor(AgentSession $session, AttentionOrigin $origin): string
    {
        if ($origin->type !== AttentionOrigin::MESSAGE) {
            return $this->texts->render('core.messages.attention');
        }

        $isTerminal = $session->terminal_name !== null;

        if (! $isTerminal && ! $session->profile_key->equals(ProfileBase::scriptEditor()->key)) {
            return $this->texts->render('core.messages.attention');
        }

        $message = MessageResolver::withId($origin->id)->resolve();

        if ($isTerminal) {
            $text = AgentText::of('core.messages.terminal_prompt', ['body' => $message->body]);

            return $this->texts->render($text);
        }

        $found = ScriptEditorBindingResolver::currentForAgent($session->agent_id)->optional()->resolve();

        if ($found->isEmpty()) {
            return $this->texts->render('core.messages.attention');
        }

        $binding = $found->get();

        if (! $binding->belongsToInbox($message->inbox_id)) {
            return $this->texts->render('core.messages.attention');
        }

        $request = AgentText::of('core.scripts.owner_request', [
            'profile' => $binding->profile_key->key,
            'inbox' => $message->inbox_id,
            'number' => $message->number,
            'body' => $message->body,
        ]);

        return $this->texts->render($request);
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
        $isAwake = AgentResolver::optionalById($agentId)->resolve()->map(fn (Agent $agent) => ! $agent->isRetired())->getOrElse(false);

        if (! $isAwake) {
            return None::create();
        }

        $live = AgentSessionResolver::liveFor($agentId)->optional()->resolve();

        if ($live->isDefined()) {
            return $live;
        }

        return AgentSessionResolver::latestFor($agentId)->optional()->resolve();
    }
}
