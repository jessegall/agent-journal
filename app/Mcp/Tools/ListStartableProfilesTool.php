<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\SubagentReader;
use App\Mcp\Attributes\VisibleToProfiles;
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
 * Lists the profiles the calling agent may start a subagent of, with the key agents_start takes.
 */
#[IsReadOnly]
#[Name(self::NAME)]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Description('List the profiles you may start a subagent of, each with its key, name and what it does; pass a key to agents_start as profile_key.')]
final class ListStartableProfilesTool extends JournalReadTool
{
    public const string NAME = 'agents_profiles';

    public function __construct(private readonly SubagentReader $reader, private readonly CurrentSession $session) {}

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    protected function read(ToolArguments $arguments): ToolResult
    {
        $profiles = $this->reader->startableProfiles($this->session->sessionId());

        return ToolResult::succeeded(['profiles' => $profiles], [new NextAction('agents_start', [])]);
    }
}
