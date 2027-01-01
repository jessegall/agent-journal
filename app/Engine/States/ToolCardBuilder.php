<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Settings\Settings;
use App\Engine\States\Contracts\HeldToTalk;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Data\ToolFrameData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Exceptions\StateRefused;

/**
 * Writes down the rules of the states of a stack for the next tool of a run.
 */
final readonly class ToolCardBuilder
{
    public function __construct(
        private StateTypeRegistry $types,
        private ToolIndex $tools,
        private Settings $settings,
    ) {}

    /**
     * The card of the states for the run of the caller.
     *
     * @param  list<ActorState>  $states  the stack, top first
     * @param  ToolCaller  $caller
     * @return ToolCardData
     */
    public function cardOf(array $states, ToolCaller $caller): ToolCardData
    {
        $frames = [];

        foreach ($states as $state) {
            $rules = $this->rulesOf($state, $caller);

            if ($rules !== []) {
                $frames[] = ToolFrameData::from(['rules' => $rules]);
            }
        }

        return ToolCardData::from([
            'runId' => $caller->runId->getOrThrow(StateRefused::cardWithoutRun()),
            'frames' => $frames,
            'journalToolTypes' => $this->journalToolTypes(),
            'showsLines' => $caller->isInTerminal && $this->settings->switchOf(ProviderHookProtocol::SHOW_CONTEXT),
            'refusalsTitle' => __('core.prompts.refusals'),
            'catchingUp' => __('core.prompts.catching_up'),
            'isHeld' => array_any($states, self::isHolding(...)),
        ]);
    }

    /**
     * What each tool of the journal does that reads, writes or runs something outside the journal, by its name.
     *
     * @return array<string, ToolType>
     */
    private function journalToolTypes(): array
    {
        $types = [];

        foreach ($this->tools->namesWith(ToolUse::class) as $name) {
            foreach ($this->tools->classNamed($name)->flatMap(ToolUse::of(...)) as $type) {
                $types[$name] = $type;
            }
        }

        return $types;
    }

    /**
     * Whether the state holds the agent to talking.
     */
    private static function isHolding(ActorState $state): bool
    {
        return $state instanceof HeldToTalk && $state->isHeldToTalk();
    }

    /**
     * The rules of the state and of its behaviours; none for a state that is finished.
     *
     * @param  ActorState  $state
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    private function rulesOf(ActorState $state, ToolCaller $caller): array
    {
        if ($state->isFinished()) {
            return [];
        }

        $rules = [];

        foreach ([$state, ...$state->behaviours()] as $receiver) {
            array_push($rules, ...$this->rulesOfReceiver($receiver, $caller));
        }

        return $rules;
    }

    /**
     * The rules of the receiver, with a refusal for a behaviour that handles tools without declaring its rules.
     *
     * @param  StateReceiver  $receiver
     * @param  ToolCaller  $caller
     * @return iterable<ToolRuleData>
     */
    private function rulesOfReceiver(StateReceiver $receiver, ToolCaller $caller): iterable
    {
        if ($receiver instanceof ToolRuleSource) {
            return $receiver->toolRules($caller);
        }

        if ($this->types->isHandledBy($receiver::class, HookType::ToolRequested)) {
            throw StateRefused::missingToolRules($receiver::class);
        }

        return [];
    }
}
