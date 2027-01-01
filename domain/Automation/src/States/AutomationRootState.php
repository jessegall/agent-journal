<?php

declare(strict_types=1);

namespace Domain\Automation\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HeldLine;
use App\Engine\Triggers\BeforeToolMatcher;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\TriggerRegistry;
use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Events\DraftGiven;
use Domain\Automation\Support\AutomationTriggers;
use Domain\Automation\Support\MomentAutomations;
use Domain\Automation\Support\WaitingMomentsCache;
use Domain\Core\Agents\AgentActorType;
use Generator;
use Illuminate\Support\Str;

/**
 * Gives an agent the automation drafts of its user that were left to it, and starts the automations of its chats that
 * wait for a tool it is about to use. It never holds the tool.
 */
#[State(AgentActorType::class, 'automation.root', isRoot: true)]
final class AutomationRootState extends ActorState implements ToolRuleSource
{
    use HasNoToolRules;

    public function __construct(
        private readonly AutomationTriggers $automations,
        private readonly WaitingMomentsCache $waiting,
        private readonly TriggerRegistry $triggers,
        private readonly MomentAutomations $moments,
        private readonly BeforeToolMatcher $matcher,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Starts the automations that wait for the tool the agent is about to use.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, RunAutomationCommand>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        $keys = array_values(array_filter($this->automations->agentKeys(), $this->isBeforeTool(...)));
        $occurrence = 'tool:'.$call->toolUseId()->getOrCall(static fn (): string => (string) Str::ulid());

        $isMetByKey = [];

        foreach ($this->waiting->waitingAmong($keys) as $key) {
            foreach ($this->triggers->find($key) as $trigger) {
                $isMetByKey[$key] = $this->meetsCall(?, $trigger, $call);
            }
        }

        yield from $this->moments->commandsFor($this->actorId, $isMetByKey, "{$occurrence}:{$this->actorId}");
    }

    // ----------[ Events ]----------

    /**
     * Holds the line about the draft until the next step of the agent.
     *
     * @param  DraftGiven  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('actorId')]
    public function onDraftGiven(DraftGiven $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new HeldLine($event->source, $event->line);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the call of a tool meets the condition of the trigger.
     */
    private function meetsCall(TriggerConditionData $condition, Trigger $trigger, HookCall $call): bool
    {
        return $trigger instanceof BeforeTool && $this->matcher->meets($trigger, $condition, $call);
    }

    /**
     * Whether the trigger of the key is one before a tool.
     */
    private function isBeforeTool(string $key): bool
    {
        return $this->triggers->isOfType($key, BeforeTool::class);
    }
}
