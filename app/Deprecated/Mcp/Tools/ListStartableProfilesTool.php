<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Mcp\Data\DispatchOptionsData;
use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Contracts\CurrentSession;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * Lists what the calling agent may dispatch a child with: the profiles, and its own session's driver, account, model
 * and effort to copy.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name(self::NAME)]
#[Description('List what you may dispatch a child agent with: every profile with its key, name and what it does, and your own driver, account_id, model and effort, which a child may take as they are; pass them to dispatch_subagent.')]
final class ListStartableProfilesTool extends JournalReadTool
{
    public const string NAME = 'startable_profiles_list';

    public function __construct(private readonly CurrentSession $session, private readonly AgentProfileReader $profiles) {}

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $options = DispatchOptionsData::ofSession($this->session->sessionId(), $this->profiles->currentProfiles());

        return ToolResult::succeeded($options, [new NextAction('dispatch_subagent', [])]);
    }
}
