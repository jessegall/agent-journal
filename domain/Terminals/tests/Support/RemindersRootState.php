<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;

/**
 * Refuses the first stop of an agent that used enough tools, as a state of any other domain may do.
 */
#[State(AgentActorType::class, 'reminders.root', isRoot: true)]
final class RemindersRootState extends ActorState
{
    /**
     * The setting with the number of tools after which a stop is refused.
     */
    public const string TOOL_USES_BEFORE_REMINDER = 'reminders.tool_uses';

    public int $toolUses = 0;

    public bool $wasStopRefused = false;

    public function __construct(private readonly Settings $settings) {}

    // ----------[ Hooks ]----------

    /**
     * Counts the tool the agent used.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        $this->toolUses++;

        return [];
    }

    /**
     * Refuses the stop once after enough tools.
     *
     * @param  HookCall  $call
     * @return list<StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): array
    {
        if ($this->wasStopRefused || $this->toolUses < $this->settings->numberOf(self::TOOL_USES_BEFORE_REMINDER)) {
            return [];
        }

        $refusal = StateResponse::refuseStop('Look at your reminders first.', new Some('reminders'));

        return [$refusal, new OnDelivery($this->noteRefusedStop(...), new Some($refusal))];
    }

    // ----------[ Internals ]----------

    /**
     * Notes that the stop was refused, so the next one passes.
     *
     * @return list<never>
     */
    private function noteRefusedStop(): array
    {
        $this->wasStopRefused = true;

        return [];
    }
}
