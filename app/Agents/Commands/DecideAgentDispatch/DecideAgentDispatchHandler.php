<?php

declare(strict_types=1);

namespace App\Agents\Commands\DecideAgentDispatch;

use App\Agents\Commands\DispatchAgent\Support\DispatchReceipt;
use App\Agents\Enums\DispatchDecision;
use App\Agents\Exceptions\DispatchRefused;
use App\Agents\SubagentDispatcher;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentDispatchRequest;
use App\Projects\Contracts\ProjectDirectory;
use App\Values\ProfileKey;

/**
 * Takes the owner's decision once, on exactly the request shown; an approval rechecks that the parent still runs the
 * session that asked and that the owner may use the place, then starts the subagent in the owner's scope.
 */
final readonly class DecideAgentDispatchHandler implements CommandHandler
{
    public function __construct(private ProjectDirectory $directory, private SubagentDispatcher $subagentDispatcher) {}

    public function handle(DecideAgentDispatchCommand $command): DispatchReceipt|null
    {
        $request = AgentDispatchRequest::findLockedById($command->dispatchRequestId);

        if ($command->decision === DispatchDecision::Declined) {
            $request->decide(DispatchDecision::Declined, $command->digest);

            return null;
        }

        $parent = Agent::query()->findOrFail($request->parent_agent_id);

        if ($parent->current_session_id !== $request->parent_session_id || $parent->isRetired()) {
            throw DispatchRefused::parentGone($request->id);
        }

        $request->decide(DispatchDecision::Approved, $command->digest);

        return $this->subagentDispatcher->start(
            $request->parent_session_id,
            ProfileKey::from($request->profile_key),
            $this->directory->workspaceFor($request->source_id, $request->source_type, $request->workspace_mode),
            $request->name,
            $request->work,
            $request->start_request_id,
        );
    }
}
