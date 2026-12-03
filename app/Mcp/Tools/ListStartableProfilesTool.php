<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\DispatchOptionsData;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Sessions\Contracts\CurrentSession;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * Lists what the calling agent may dispatch a child with: the profiles, and its own session's driver, account, model
 * and effort to copy.
 */
#[IsReadOnly]
#[Name(self::NAME)]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Description('List what you may dispatch a child agent with: every profile with its key, name and what it does, and your own driver, account_id, model and effort, which a child may take as they are; pass them to dispatch_subagent.')]
final class ListStartableProfilesTool extends JournalReadTool
{
    public const string NAME = 'agents_profiles';

    public function __construct(private readonly CurrentSession $session) {}

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    protected function read(ToolArguments $arguments): ToolResult
    {
        $options = DispatchOptionsData::ofSession($this->session->sessionId());

        return ToolResult::succeeded($options, [new NextAction('dispatch_subagent', [])]);
    }
}
