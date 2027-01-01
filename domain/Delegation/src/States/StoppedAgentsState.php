<?php

declare(strict_types=1);

namespace Domain\Delegation\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HeldLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\StoppedAgent;
use Domain\Core\Agents\StoppedAgents;
use Generator;
use Override;

/**
 * Names each stopped agent's retirement blocker once.
 */
#[State(AgentActorType::class, 'delegation.stopped-agents', uniqueBy: new Some([]))]
final class StoppedAgentsState extends ActorState
{
    /**
     * The setting that holds after how many tool uses an agent is reminded of its stopped child agents.
     */
    public const string TOOL_USES_BEFORE_REMINDING = 'delegation.tool_uses_before_stopped_reminder';

    /**
     * How many stopped child agents one line names.
     */
    private const int NAMED_LIMIT = 10;

    /**
     * The tools the agent used since it was last reminded, or since the state began.
     */
    public int $toolUses = 0;

    /**
     * Whether the agent has no child agent left in the lists.
     */
    public bool $hasNoneLeft = false;

    /**
     * The last reason named for each stopped agent.
     *
     * @var array<string, string>
     */
    public array $notified = [];

    public function __construct(
        private readonly Settings $settings,
        private readonly AgentsApi $agents,
        private readonly StoppedAgents $stopped,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->hasNoneLeft;
    }

    /**
     * A child agent that is given work starts the state again before it left.
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        $this->hasNoneLeft = false;
    }

    // ----------[ Hooks ]----------

    /**
     * Counts the tool use, and names the stopped child agents once the count is due.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, HeldLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        $every = $this->settings->numberOf(self::TOOL_USES_BEFORE_REMINDING);

        if ($every === 0) {
            return;
        }

        $this->toolUses++;

        if ($this->toolUses < $every) {
            return;
        }

        $this->toolUses = 0;

        yield from $this->reminder();
    }

    // ----------[ Internals ]----------

    /**
     * One line that names the stopped child agents; none while there are none.
     *
     * @return Generator<mixed, HeldLine>
     */
    private function reminder(): Generator
    {
        $filters = AgentFilters::givenWorkBy($this->actorId)->undismissed();
        $stopped = $this->agents->findMany($filters, $this->stopped);

        if ($stopped->isEmpty()) {
            $this->hasNoneLeft = ! $this->agents->exists($filters);
        }

        $this->notified = array_intersect_key($this->notified, $stopped->all());

        $unmentioned = $stopped->reject(fn (StoppedAgent $agent): bool => isset($this->notified[$agent->agentId])
            && $this->notified[$agent->agentId] === $agent->reason)->values()->all();

        if ($unmentioned === []) {
            return;
        }

        foreach (array_slice($unmentioned, 0, self::NAMED_LIMIT) as $agent) {
            $this->notified[$agent->agentId] = $agent->reason;
        }

        $source = 'stopped-agents:'.$unmentioned[0]->agentId;

        yield new HeldLine($source, self::textOf($unmentioned));
    }

    /**
     * The words that name at most ten of the stopped child agents and count the others.
     *
     * @param  non-empty-list<StoppedAgent>  $stopped
     * @return string
     */
    private static function textOf(array $stopped): string
    {
        $named = array_slice($stopped, 0, self::NAMED_LIMIT);
        $names = implode(', ', array_map(static fn (StoppedAgent $agent): string => $agent->prompt(), $named));
        $others = count($stopped) - count($named);

        if ($others > 0) {
            $names = __('delegation.prompts.stopped_agents_more', [
                'names' => $names,
                'count' => $others,
            ]);
        }

        return trans_choice('delegation.prompts.stopped_agents', count($stopped), ['names' => $names]);
    }
}
