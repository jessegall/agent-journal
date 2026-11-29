<?php

declare(strict_types=1);

namespace App\Agents\Commands\RenewRuntimeLease;

use App\Agents\Exceptions\LeaseRefused;
use App\Agents\Values\RuntimeLease;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Projects\BindingRuntimeLease;
use App\Models\Projects\PlacementGrant;
use App\Models\Projects\ProjectBinding;
use App\Projects\Values\PlacementTuple;
use Carbon\CarbonImmutable;

/**
 * Checks the binding, its authority generation, the runtime and its start grant, that its session still runs for the
 * binding's main agent or a child of it, and that the agent's placement grant still matches whole, on every renewal,
 * and answers the runtime's own lease by server time; a presence report never renews it.
 */
final readonly class RenewRuntimeLeaseHandler implements CommandHandler
{
    public function handle(RenewRuntimeLeaseCommand $command): RuntimeLease
    {
        $binding = ProjectBinding::findLockedById($command->bindingId);

        if (! $binding->isReportableBy($command->hostId)) {
            throw LeaseRefused::for($command->runtimeId, 'the binding is not this host\'s or is revoked');
        }

        if ($command->authorityGeneration !== $binding->authority_generation) {
            throw LeaseRefused::for($command->runtimeId, 'the binding\'s authority generation changed');
        }

        $runtime = AgentRuntime::query()->whereKey($command->runtimeId)->first();

        if (! $runtime instanceof AgentRuntime
            || $runtime->host_id !== $command->hostId
            || $runtime->process_generation !== $command->runtimeGeneration
            || $runtime->canonical_folder !== $binding->canonical_root) {
            throw LeaseRefused::for($command->runtimeId, 'the runtime is not this binding\'s in its generation');
        }

        // The start claims the runtime's grant once it opens, so a live runtime is one whose session still runs.
        if (! AgentSession::isRunningFor($runtime->agent_session_id, $binding->main_agent_id)) {
            throw LeaseRefused::for(
                $command->runtimeId,
                'the runtime\'s session of the binding\'s agent no longer runs',
            );
        }

        $agent = Agent::query()->findOrFail($binding->main_agent_id);

        $grant = PlacementGrant::findForAgent($agent->id)
            ?? throw LeaseRefused::for($command->runtimeId, 'the binding\'s agent holds no placement grant');

        if (! $grant->places(PlacementTuple::current($binding, $agent))) {
            throw LeaseRefused::for($command->runtimeId, 'the placement changed since it was granted, or was revoked');
        }

        $now = CarbonImmutable::now();
        $expiresAt = $now->addSeconds(RuntimeLease::SECONDS);
        BindingRuntimeLease::create($binding, $runtime->id, $runtime->process_generation, $grant, $expiresAt);

        return new RuntimeLease(
            $runtime->id,
            $runtime->process_generation,
            $now->toIso8601String(),
            $expiresAt->toIso8601String(),
        );
    }
}
