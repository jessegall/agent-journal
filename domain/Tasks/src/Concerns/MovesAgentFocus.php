<?php

declare(strict_types=1);

namespace Domain\Tasks\Concerns;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use Domain\Tasks\Contracts\Work\Focusable;

/**
 * Moves an agent's one focus onto a record, or takes it off, under the agent's lock.
 *
 * @deprecated
 */
trait MovesAgentFocus
{
    private function focusAgentOn(ActorReference $agent, Focusable $focusable): void
    {
        $focusable->assertFocusable();
        $locked = $this->lockedFocusingAgent($agent);
        $record = $focusable->focusIdentity();

        if (! $locked->hasAgentFocus()) {
            $locked->createAgentFocus($record);

            return;
        }

        $locked->getAgentFocus()->moveTo($record);
    }

    private function clearAgentFocusOn(ActorReference $agent, Focusable $focusable): void
    {
        $locked = $this->lockedFocusingAgent($agent);
        $isFocused = $locked->hasAgentFocus() && $locked->getAgentFocus()->holds($focusable->focusIdentity());

        if ($isFocused) {
            $locked->deleteAgentFocus();
        }
    }

    private function lockedFocusingAgent(ActorReference $agent): Agent
    {
        return AgentResolver::one($agent->id)->locked()->resolve();
    }
}
