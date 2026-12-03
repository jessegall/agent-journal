<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Data\SubagentBranchData;
use App\Agents\SubagentReader;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * Lists the jobs the calling agent delegated, oldest first, a page at a time; listing acknowledges no result.
 */
#[IsReadOnly]
#[Name(self::NAME)]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Description('List the jobs you delegated, oldest first, with each job\'s agent and status; give the continuation a result gave for the next page. Read a result with agents_result.')]
final class ListSubagentsTool extends JournalReadTool
{
    public const string NAME = 'agents_list';

    public function __construct(private readonly SubagentReader $reader, private readonly CurrentActor $actors) {}

    public function schema(JsonSchema $schema): array
    {
        return ['continuation' => $schema->string()];
    }

    protected function read(ToolArguments $arguments): ToolResult
    {
        $branch = $this->reader->ownBranch($this->actors->actor()->id, $arguments->optionalText('continuation'));

        $nextActions = $this->nextActions($branch);

        return ToolResult::succeeded($branch, $nextActions);
    }

    /**
     * @return array{}|array{NextAction}
     */
    private function nextActions(SubagentBranchData $branch): array
    {
        if ($branch->nextCursor === null) {
            return [];
        }

        return [new NextAction(self::NAME, ['continuation' => $branch->nextCursor])];
    }
}
