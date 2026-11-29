<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Agents\Commands\DispatchAgent\DispatchReceipt;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Enums\ConversationModeType;
use App\Bus\Contracts\CommandBus;
use App\Models\Agents\AgentSession;
use App\Projects\Values\ProjectWorkspace;
use App\Resolvers\ProfileSelections;
use App\Sessions\Enums\StartOriginType;
use App\Values\ProfileKey;
use App\Values\StartRequest;

/**
 * Makes a helper in its workspace and starts it under its parent's session, as nested commands of the dispatch or of
 * the owner's approval, so a refused start makes no helper and no checkout; its access is its profile's.
 */
final readonly class HelperStarts
{
    public function __construct(private ProfileSelections $profiles, private CommandBus $commands) {}

    public function start(
        string $parentSessionId,
        ProfileKey $profileKey,
        ProjectWorkspace $workspace,
        string $name,
        string $work,
        string $requestId,
    ): DispatchReceipt {
        $parentDriver = AgentSession::query()->findOrFail($parentSessionId)->selection->driver;
        $profile = $this->profiles->selectForHelper($profileKey, $parentDriver);

        $helper = $this->commands->run(
            new CreateAgentCommand($name, $profileKey->key, $workspace->projectId, $workspace),
        );

        $receipt = $this->commands->run(new StartAgentCommand(new StartRequest(
            $requestId,
            $helper->id,
            $profile->selection,
            StartOriginType::OwnerRequest,
            null,
            $work,
            ConversationModeType::New,
            $parentSessionId,
            $profile->startPolicy(),
            $profile->defaults->defaultDriverType,
        )));

        return new DispatchReceipt(
            $helper->id,
            $receipt->sessionId,
            $workspace->projectId,
            $workspace->environmentId,
            $workspace->mode,
            $profile->base->mayChangeWorkspaceFiles(),
        );
    }
}
