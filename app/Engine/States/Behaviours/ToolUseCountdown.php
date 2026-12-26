<?php

declare(strict_types=1);

namespace App\Engine\States\Behaviours;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Behaviour;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * While its state counts, lets an agent use a few more tools, then refuses every tool that may change something until
 * the state stops counting; reading tools and the journal's own tools always pass, so the agent can do what it owes.
 */
final class ToolUseCountdown extends Behaviour implements ToolRuleSource
{
    public function __construct(
        private readonly ToolUseCounter $owner,
        private readonly int $limit,
        private readonly string $reason,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if ($caller->isObserved || ! $this->isSpent()) {
            return [];
        }

        return [ToolRuleData::deny(ToolConditionData::ofTypes(...ToolType::countedTypes()), $this->reason)];
    }

    /**
     * Counts the tool use while there are uses left.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): array
    {
        if (! $this->isAllowedWithoutCounting($call) && $this->hasToolUsesLeft()) {
            $this->owner->countToolUse();
        }

        return [];
    }

    /**
     * Whether the tool call may pass without being counted.
     */
    private function isAllowedWithoutCounting(HookCall $call): bool
    {
        return ! $this->owner->isCounting() || $call->toolType->isAlwaysAllowed();
    }

    /**
     * Whether the state counts and every allowed use is gone.
     */
    private function isSpent(): bool
    {
        return $this->owner->isCounting() && ! $this->hasToolUsesLeft();
    }

    /**
     * Whether fewer tool uses were counted than the limit allows.
     */
    private function hasToolUsesLeft(): bool
    {
        return $this->owner->countedToolUses() < $this->limit;
    }
}
