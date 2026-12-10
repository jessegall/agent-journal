<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Deprecated\Access\Data\SessionAuthorization;
use App\Agents\Dtos\AgentSessionDisplay;
use App\Agents\Enums\AgentPresence;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStartChoice;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Sessions\Contracts\AgentCatalogue;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Data\ProfileSnapshot;
use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\Enums\SessionActivityStatus;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\Exceptions\StackTargetRefused;
use App\Deprecated\Support\IdList;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Enums\AgentAction;
use Domain\Chat\Enums\StatusActionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;

/**
 * The agents the actor may see as the chat shows them, each with its live session, read in two queries: the agents,
 * and their running sessions.
 *
 * @deprecated
 */
final readonly class ChatAgentCatalogue
{
    /**
     * How many agents the chat lists; more agents than this is not a working setup.
     */
    public const int AGENTS_SHOWN = 50;

    public const string RECOVERY_LABEL = 'Recovery required';

    public function __construct(

        private AgentCatalogue $catalogue,
        private DriverService $drivers,
        private AgentProfileReader $profiles,

    ) {}

    /**
     * The agents the actor may see, oldest first, as the chat shows them.
     *
     * @return list<ChatAgent>
     */
    public function visible(): array
    {
        $agents = $this->visibleQuery()->byCreatedAt()->limit(self::AGENTS_SHOWN)->get();

        return $this->optionsOf($agents);
    }

    /**
     * The agents among those ids the actor may see, in the order of the ids; one out of sight is left out.
     *
     * @param  string|list<string>  ...$ids
     * @return list<ChatAgent>
     */
    public function visibleAmong(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $positions = array_flip($flatIds);
        $found = $this->visibleQuery()->whereKey($flatIds)->limit(count($flatIds))->get();

        return $this->optionsOf($found->sortBy(fn (Agent $agent) => $positions[$agent->id])->values());
    }

    /**
     * One agent the actor may see, refused like a missing one when it is out of sight.
     *
     * @throws StackTargetRefused
     */
    public function visibleAgent(string $agentId): ChatAgent
    {
        $found = $this->visibleAmong($agentId);

        if (! $this->hasMatchingAgents($found)) {
            throw StackTargetRefused::forTarget("agent {$agentId}");
        }

        return $found[0];
    }

    /**
     * A query of agents visible to the current actor, for a bounded listing that sets its own order.
     *
     * @return Builder<Agent>
     */
    public function visibleQuery(): Builder
    {
        return $this->catalogue->visibleQuery();
    }

    /**
     * @param  EloquentCollection<int, Agent>  $agents
     * @return list<ChatAgent>
     */
    private function optionsOf(EloquentCollection $agents): array
    {
        $agents->load('liveSession.latestTurn');
        $nextStarts = $this->nextStartsOf($agents);
        $read = [];
        $options = [];

        foreach ($agents as $agent) {
            $session = $agent->liveSession;
            $profile = $this->profileOf($agent, $session, $read);
            $options[] = $this->optionOf($agent, $session, $nextStarts[$agent->id] ?? null, $profile);
        }

        return $options;
    }

    /**
     * The model and effort each agent's next start runs on: the one the owner chose for it, or else its last
     * session's, which a resume starts like.
     *
     * @param  EloquentCollection<int, Agent>  $agents
     * @return array<string, array{string, string|null}>
     */
    private function nextStartsOf(EloquentCollection $agents): array
    {
        $agents->load('latestSession');
        $choices = $this->startChoicesOf($agents);
        $started = $agents->filter(static fn (Agent $agent) => $agent->latestSession !== null);

        $latest = $started->mapWithKeys(static fn (Agent $agent) => [
            $agent->id => [
                $agent->latestSession->model,
                $agent->latestSession->effort,
            ],
        ])->all();

        $selected = array_map(fn (AgentStartChoice $choice) => [
            $choice->model,
            $choice->effort,
        ], $choices);

        return [
            ...$latest,
            ...$selected,
        ];
    }

    /**
     * @param  array{string, string|null}|null  $nextStart  the model and effort the agent's next start runs on
     */
    private function optionOf(
        Agent $agent,
        AgentSession|null $session,
        array|null $nextStart,
        SessionAuthorization $profile,
    ): ChatAgent {
        $isLive = $session !== null;
        $presence = AgentPresence::of($agent->isRetired(), $isLive);
        $offered = AgentAction::offeredFor($agent->isRetired(), $isLive);
        $activity = $session?->turn_status->activity() ?? SessionActivityStatus::Stopped;
        $canDispatch = $agent->canDispatch($profile);
        $canDispatchNative = $agent->canDispatchNative($profile);

        $actions = array_map(
            fn (AgentAction $action) => StatusAction::of(StatusActionType::from($action->value)),
            $offered,
        );

        $status = $this->statusOf($session, $activity, $presence, $actions);

        $assignee = $agent->assigneeIdentity();
        $isRetired = $agent->isRetired();
        $sessionId = $session?->id;
        $sessionDriver = $session?->driver_key;
        $sessionDriverLabel = $this->sessionDriverLabel($session);

        $sessionDetails = AgentSessionDisplay::from([
            'sessionId' => $sessionId,
            'sessionDriverLabel' => $sessionDriverLabel,
            'sessionModel' => $session->model ?? $nextStart[0] ?? null,
            'sessionEffort' => $session->effort ?? $nextStart[1] ?? null,
        ]);

        return new ChatAgent(
            $agent->id,
            $agent->name,
            $agent->profile_key,
            $assignee,
            $isRetired,
            $presence,
            $sessionDetails,
            $offered,
            $status,
            sessionDriver: $sessionDriver,
            canDispatch: $canDispatch,
            canDispatchNative: $canDispatchNative,
        );
    }

    /**
     * The agent's status: recovery required, in the provider's words, when its newest turn failed so; otherwise its
     * activity, or its presence with no session, and the last turn failure.
     *
     * @param  list<StatusAction>  $actions
     */
    private function statusOf(
        AgentSession|null $session,
        SessionActivityStatus $activity,
        AgentPresence $presence,
        array $actions,
    ): AgentStatus {
        $recovery = Option::fromValue($session?->latestTurn?->failure)->filter(self::isRecoveryRequired(...));

        if ($recovery->isDefined()) {
            $reason = $recovery->get()->reason;

            $recoveryActions = [
                ...$actions,
                ...self::recoveryActions(),
            ];

            return new AgentStatus($activity, self::RECOVERY_LABEL, $reason, null, null, null, null, $recoveryActions);
        }

        $label = $session === null ? $presence->label() : $activity->label();

        return new AgentStatus($activity, $label, $session?->turn_failure, null, null, null, null, $actions);
    }

    /**
     * What the owner may choose for a session its provider refused: the same provider session once more, or a new one.
     *
     * @return list<StatusAction>
     */
    private static function recoveryActions(): array
    {
        return [
            StatusAction::of(StatusActionType::RetryProviderSession),
            StatusAction::of(StatusActionType::StartNewProviderSession),
        ];
    }

    private static function isRecoveryRequired(TurnFailure $failure): bool
    {
        return $failure->isRecoveryRequired();
    }

    /**
     * The profile the agent's rights are weighed against: its live session's pin, or the profile it would start on;
     * each pin is read once for the whole list. An agent without a profile is limited by none.
     *
     * @param  array<string, SessionAuthorization>  $read
     */
    private function profileOf(Agent $agent, AgentSession|null $session, array &$read): SessionAuthorization
    {
        $key = $session->profile_key ?? $agent->profile_key;
        $revision = $session?->profile_revision;

        if ($key === null) {
            return new SessionAuthorization();
        }

        $readKey = "{$key}@{$revision}";

        $read[$readKey] ??= $this->snapshotOf($key, $revision)->authorization;

        return $read[$readKey];
    }

    private function snapshotOf(StartProfileKey $key, int|null $revision = null): ProfileSnapshot
    {
        if ($revision === null) {
            return $this->profiles->snapshotFor($key);
        }

        return $this->profiles->admittedPin($key, $revision);
    }

    private function sessionDriverLabel(AgentSession|null $session = null): string|null
    {
        if ($session === null) {
            return null;
        }

        return $this->drivers->get($session->driver_key)->label();
    }

    /**
     * The chosen next start of each agent that has one, by agent id.
     *
     * @param  EloquentCollection<int, Agent>  $agents
     * @return array<string, AgentStartChoice>
     */
    private function startChoicesOf(EloquentCollection $agents): array
    {
        $choices = [];

        foreach ($agents->load('startChoice') as $agent) {
            if ($agent->startChoice !== null) {
                $choices[$agent->id] = $agent->startChoice;
            }
        }

        return $choices;
    }

    /**
     * @param  array<array-key, mixed>  $found
     *
     * @phpstan-assert-if-true !array{} $found
     */
    private function hasMatchingAgents(array $found): bool
    {
        return $found !== [];
    }
}
