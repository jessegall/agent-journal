<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Agents\Concerns\IncludesAgentSessionDisplay;
use App\Agents\Dtos\AgentSessionDisplay;
use App\Agents\Enums\AgentPresence;
use App\Agents\Enums\RestartSetting;
use App\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Enums\AgentAction;
use Domain\Chat\Support\AgentChatSummary;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent Home lists, live or idle, with the actions it offers now and its chat with the viewer as the chat list shows
 * it.
 */
#[TypeScript]
final class AgentOptionData extends Data
{
    use IncludesAgentSessionDisplay;

    /**
     * @param  list<AgentAction>  $actions
     * @param  list<RestartSetting>  $pendingRestart
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        #[Hidden]
        public readonly AgentSessionDisplay $sessionDetails,
        public readonly StartProfileKey $profileKey,
        public readonly bool $isRetired,
        public readonly AgentPresence $presence,
        public readonly string $presenceLabel,
        public readonly array $actions,
        // What the agent is doing now, the words for it and what may be done.
        public readonly AgentStatusData $status,
        // The driver, model and effort the live session runs on; none without a session.
        public readonly string|null $sessionDriver,
        // The viewer's chat with the agent by its inbox, which its tab opens; none before they have one.
        #[Ulid]
        public readonly string|null $inboxId,
        // The viewer's unread messages in its chat, and when that chat last moved; none while it holds nothing.
        public readonly int $unreadCount,
        public readonly CarbonImmutable|null $lastActiveAt,
        // Whether a question of it waits for the viewer's answer.
        public readonly bool $waitsOnYou,
        public readonly string $scratchFolderDescription,
        // Whether the agent may dispatch journal subagents and its driver's own, and whether the viewer may set both.
        public readonly bool $canDispatch,
        public readonly bool $canDispatchNative,
        public readonly bool $canEditDispatch,
        public readonly bool $canEditProjects,
        public readonly string $renameUrl,
        public readonly array $pendingRestart,
        public readonly string|null $chatName = null,
    ) {}

    /**
     * @param  list<RestartSetting>  $pendingRestart
     */
    public static function fromAgentOption(
        ChatAgent $agent,
        AgentChatSummary $activity,
        string $scratchFolderDescription,
        bool $canEditDispatch,
        bool $canEditProjects,
        array $pendingRestart,
    ): self {
        return self::from([
            'id' => $agent->agentId,
            'name' => $agent->name,
            'sessionDetails' => $agent->sessionDetails,
            'profileKey' => $agent->profileKey,
            'isRetired' => $agent->isRetired,
            'presence' => $agent->presence,
            'presenceLabel' => $agent->presence->label(),
            'actions' => $agent->actions,
            'status' => $agent->status,
            'sessionDriver' => $agent->sessionDriver,
            'inboxId' => $activity->inboxId,
            'chatName' => $activity->chatName,
            'unreadCount' => $activity->unreadCount,
            'lastActiveAt' => $activity->lastActiveAt,
            'waitsOnYou' => $activity->waitsOnYou,
            'scratchFolderDescription' => $scratchFolderDescription,
            'canDispatch' => $agent->canDispatch,
            'canDispatchNative' => $agent->canDispatchNative,
            'canEditDispatch' => $canEditDispatch,
            'canEditProjects' => $canEditProjects,
            'renameUrl' => route('agents.rename', $agent->agentId, absolute: false),
            'pendingRestart' => $pendingRestart,
        ]);
    }
}
