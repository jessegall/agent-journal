<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Values\AgentProjectReceipt;
use App\Models\Agents\Agent;
use App\Models\Projects\Project;
use App\Values\ProjectOwner;

final class AgentProjectNotice
{
    public static function of(Agent $agent, AgentProjectReceipt $receipt): string
    {
        $target = $receipt->target;
        $present = self::place($agent->projectOwner());
        $project = $target->isGlobal() ? '' : Project::findForId($target->projectId())->label;
        $change = $target->isGlobal() ? 'has no project' : "works in {$project}";

        $pending = $target->isGlobal()
            ? 'will have no project once its session has ended'
            : "moves to {$project} once its session has ended";

        return match ($receipt->outcome) {
            AgentProjectOutcome::Applied => $receipt->hasEndedSession
                ? "{$agent->name} {$change}. Its session ended. The next message starts a new session."
                : "{$agent->name} {$change} from its next start.",
            AgentProjectOutcome::Pending => "{$agent->name} {$pending}. "
                ."Until then it stays {$present}.",
            AgentProjectOutcome::Cancelled => self::cancellation($agent->name, $present, $receipt),
        };
    }

    private static function cancellation(string $agent, string $present, AgentProjectReceipt $receipt): string
    {
        $target = $receipt->cancelledTarget;
        assert($target !== null);

        $destination = $target->isGlobal()
            ? 'The request to unassign'
            : 'The move to '.Project::findForId($target->projectId())->label;

        return "{$destination} was withdrawn. {$agent} stays {$present}. "
            .'Its session was already asked to stop and may still end.';
    }

    private static function place(ProjectOwner $owner): string
    {
        if ($owner->isGlobal()) {
            return 'without a project';
        }

        return 'in '.Project::findForId($owner->projectId())->label;
    }
}
