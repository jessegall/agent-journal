<?php

declare(strict_types=1);

namespace App\Engine\States\Behaviours;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Behaviour;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\StateAnswer;

/**
 * While its state counts, lets an agent use a few more tools, then refuses every tool that may change something until
 * the state stops counting; reading tools and the journal's own tools always pass, so the agent can do what it owes.
 */
final class ToolUseCountdown extends Behaviour
{
    private const array ALWAYS_ALLOWED = [ToolType::Read, ToolType::Journal];

    public function __construct(
        private readonly ToolUseCounter $owner,
        private readonly int $limit,
        private readonly string $reason,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Counts the tool use, or refuses it once the allowed uses are spent.
     *
     * @return iterable<StateAnswer>
     */
    public function onToolRequested(HookCall $call): iterable
    {
        if ($this->isAllowedWithoutCounting($call)) {
            return;
        }

        if ($this->hasToolUsesLeft()) {
            $this->owner->countToolUse();

            return;
        }

        yield StateAnswer::deny($this->reason);
    }

    /**
     * Whether the tool call may pass without being counted.
     */
    private function isAllowedWithoutCounting(HookCall $call): bool
    {
        return ! $this->owner->isCounting() || in_array($call->toolType, self::ALWAYS_ALLOWED, true);
    }

    /**
     * Whether fewer tool uses were counted than the limit allows.
     */
    private function hasToolUsesLeft(): bool
    {
        return $this->owner->countedToolUses() < $this->limit;
    }
}
