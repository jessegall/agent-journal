<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Mcp\Tools\DockRemoveTool;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent in a chat with the owner takes a docked source off the dock.
 */
#[TestsMcpTool(DockRemoveTool::class)]
final class DockRemoveToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $chats = $journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Builder');
        $entry = strtolower((string) Str::ulid());

        $source = new DockIdentity('tasks.task', strtolower((string) Str::ulid()));

        return ToolCall::by($start)
            ->arguments([
                'entry_id' => $entry,
                'type' => 'tasks.task',
                'source_id' => $source->id,
                'request_key' => 'dock-remove-1',
            ])
            ->reply(UndockSourceCommand::class, DockResult::of(DockOutcome::Removed, $entry))
            ->expects(UndockSourceCommand::class, ['entryId' => $entry, 'source' => $source]);
    }
}
