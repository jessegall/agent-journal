<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchAgent\Support;

use App\Agents\Contracts\DispatchAnswer;
use App\Projects\Enums\WorkspaceMode;

/**
 * The subagent a parent dispatched: the agent and its session, and where it works and what it may do there, as the
 * parent's conversation names the start.
 */
final readonly class DispatchReceipt implements DispatchAnswer
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $projectId,
        public string $environmentId,
        public WorkspaceMode $mode,
        public bool $writes,
    ) {}

    public function fields(): array
    {
        return [
            'status' => 'started',
            'agent_id' => $this->agentId,
            'session_id' => $this->sessionId,
            'project_id' => $this->projectId,
            'environment_id' => $this->environmentId,
            'workspace_mode' => $this->mode->value,
            'access' => $this->writes ? 'reads and writes' : 'reads only',
        ];
    }

    /**
     * The start as the parent reads it: where the subagent works, in which mode, and whether it may write.
     */
    public function line(string $parentName, string $helperName): string
    {
        $files = $this->mode === WorkspaceMode::Worktree ? 'its own Git worktree' : 'the files directly';
        $access = $this->writes ? 'reads and writes' : 'reads only, as its profile allows';

        return "{$parentName} started {$helperName} · {$files} · {$access}";
    }
}
