<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Values\AgentProjectReceipt;
use App\Models\Agents\Agent;
use App\Models\Projects\Project;

/**
 * The line the owner reads after saving an agent's access to one project: what is saved, and what holds until then.
 */
final class AgentProjectNotice
{
    public static function of(Agent $agent, AgentProjectReceipt $receipt): string
    {
        $project = Project::findForId($receipt->projectId)->label;
        $desired = $receipt->desired->phrase();
        $effective = $receipt->effective->phrase();

        return match ($receipt->outcome) {
            AgentProjectOutcome::Applied => $receipt->hasEndedSession
                ? "{$project} is {$desired} for {$agent->name}. Its session ended. "
                    .'The next message starts a new session.'
                : "{$project} is {$desired} for {$agent->name} from its next start.",
            AgentProjectOutcome::Pending => "{$project} becomes {$desired} for {$agent->name} once its session ends. "
                ."Until then it stays {$effective}.",
            AgentProjectOutcome::Stopping => "{$project} is saved as {$desired} for {$agent->name}. Its turn was "
                ."interrupted and its session is stopping; until the stop is confirmed it may still use {$effective}.",
            AgentProjectOutcome::Cancelled => "The waiting change was withdrawn. {$project} stays {$effective} for "
                ."{$agent->name}. A session already asked to stop may still end.",
        };
    }
}
