<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Agents\Data\AgentProjectAccessData;
use App\Agents\Data\AgentWorkspaceData;
use App\Agents\Enums\AgentAction;
use App\Agents\Enums\AgentPresence;
use App\Support\HomeAgent;
use Domain\Chat\Support\AgentChatSummary;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent Home lists, live or idle, with the actions it offers now and its chat with the viewer as the chat list shows
 * it.
 */
#[TypeScript]
final class AgentOptionData extends Data
{
    /**
     * @param  list<AgentAction>  $actions
     * @param  list<AgentProjectAccessData>  $projectAccess
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $profileKey,
        public readonly bool $isRetired,
        public readonly AgentPresence $presence,
        public readonly string $presenceLabel,
        public readonly string|null $sessionId,
        public readonly array $actions,
        // What the agent is doing now, the words for it and what may be done.
        public readonly AgentStatusData $status,
        // The driver, model and effort the live session runs on; none without a session.
        public readonly string|null $sessionDriver,
        public readonly string|null $sessionDriverLabel,
        public readonly string|null $sessionModel,
        public readonly string|null $sessionEffort,
        // The viewer's chat with the agent by its inbox, which its tab opens; none before they have one.
        public readonly string|null $inboxId,
        // The viewer's unread messages in its chat, and when that chat last moved; none while it holds nothing.
        public readonly int $unreadCount,
        public readonly string|null $lastActiveAt,
        // Whether a question of it waits for the viewer's answer.
        public readonly bool $waitsOnYou,
        public readonly AgentWorkspaceData|null $workspace = null,
        public readonly string|null $scratchFolderDescription = null,
        // The agent's project revision the owner's access edits are checked against.
        public readonly int $projectRevision = 0,
        #[DataCollectionOf(AgentProjectAccessData::class)]
        public readonly array $projectAccess = [],
    ) {}

    public static function fromAgentOption(
        HomeAgent $agent,
        AgentChatSummary $activity,
        string $scratchFolderDescription,
    ): self {
        return self::from([
            'id' => $agent->agentId,
            'name' => $agent->name,
            'profileKey' => $agent->profileKey,
            'isRetired' => $agent->isRetired,
            'presence' => $agent->presence,
            'presenceLabel' => $agent->presence->label(),
            'sessionId' => $agent->sessionId,
            'actions' => $agent->actions,
            'status' => $agent->status,
            'sessionDriver' => $agent->sessionDriver,
            'sessionDriverLabel' => $agent->sessionDriverLabel,
            'sessionModel' => $agent->sessionModel,
            'sessionEffort' => $agent->sessionEffort,
            'inboxId' => $activity->inboxId,
            'unreadCount' => $activity->unreadCount,
            'lastActiveAt' => $activity->lastActiveAt?->toIso8601String(),
            'waitsOnYou' => $activity->waitsOnYou,
            'workspace' => $agent->workspace,
            'projectRevision' => $agent->projectRevision,
            'projectAccess' => $agent->projectAccess,
            'scratchFolderDescription' => $agent->workspace === null ? $scratchFolderDescription : null,
        ]);
    }
}
